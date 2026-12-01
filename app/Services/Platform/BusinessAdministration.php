<?php

namespace App\Services\Platform;

use App\Models\AccessRight;
use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Platform\BusinessStatusHistory;
use App\Models\User;
use App\Notifications\BusinessRegistered;
use App\Notifications\BusinessStatusChanged;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\Notifier;
use App\Services\Subscriptions\SubscriptionService;
use App\Services\Tenancy\BusinessIdGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class BusinessAdministration
{
    public const TRANSITIONS = [
        'activate' => ['from' => ['Suspended', 'Archived', 'Inactive', ''], 'to' => Business::STATUS_ACTIVE],
        'suspend' => ['from' => ['Active', 'Inactive', ''], 'to' => Business::STATUS_SUSPENDED],
        'archive' => ['from' => ['Active', 'Suspended', 'Inactive', ''], 'to' => Business::STATUS_ARCHIVED],
    ];

    public function __construct(
        private BusinessIdGenerator $ids,
        private SubscriptionService $subscriptions,
        private PlatformSettings $settings,
        private Notifier $notifier,
        private AuditLogger $audit,
    ) {}

    /**
     * Register a business on behalf of a customer. Owner is either an existing
     * user (by id) or a new Owner account created here.
     */
    public function register(array $business, ?int $ownerId, ?array $newOwner, User $actor, bool $startTrial = true): Business
    {
        $created = DB::transaction(function () use ($business, $ownerId, $newOwner) {
            $owner = $ownerId ? User::findOrFail($ownerId) : User::create([
                'businessid' => BusinessIdGenerator::PLACEHOLDER,
                'name' => $newOwner['name'],
                'phone' => $newOwner['phone'],
                'username' => $newOwner['phone'],
                'email' => $newOwner['email'] ?? '',
                'password' => Hash::make($newOwner['password']),
                'role' => 'Owner',
                'expdate' => now()->addDays(30),
            ]);

            $b = Business::create(array_merge([
                'businessid' => BusinessIdGenerator::PLACEHOLDER,
                'userid' => $owner->id,
                'website' => '',
                'img' => 'def.png',
                'status' => Business::STATUS_ACTIVE,
                'expdate' => now()->addDays(30),
                'street' => '',
                'phone' => '',
                'email' => '',
            ], $business));
            $b->businessid = $this->ids->forBusiness($b);
            $b->save();

            BusinessMembership::updateOrCreate(
                ['businessid' => $b->businessid, 'user_id' => $owner->id],
                ['role' => 'Owner', 'status' => 'Active', 'source' => 'owner'],
            );
            if (in_array($owner->businessid, [BusinessIdGenerator::PLACEHOLDER, 'MB000000', ''], true)) {
                $owner->forceFill(['businessid' => $b->businessid])->save();
            }

            return $b;
        });

        $this->recordStatus($created, null, Business::STATUS_ACTIVE, 'Registered by platform', $actor);
        if ($startTrial) {
            $this->subscriptions->startTrial($created->businessid, $actor);
        }
        $this->audit->log('platform.business_registered', $created, new: $created->only(['businessid', 'name', 'userid']), businessid: $created->businessid, userId: $actor->id);
        $this->notifier->toPlatform('businesses.view', new BusinessRegistered($created, 'platform admin'));

        return $created;
    }

    public function changeStatus(Business $business, string $action, ?string $reason, User $actor): void
    {
        $rule = self::TRANSITIONS[$action] ?? throw new RuntimeException(__('Unknown action.'));
        $from = (string) $business->status;
        if (! in_array($from, $rule['from'], true)) {
            throw new RuntimeException("Cannot {$action} a business that is {$from}.");
        }
        if (in_array($action, ['suspend', 'archive'], true) && trim((string) $reason) === '') {
            throw new RuntimeException(__('A reason is required.'));
        }

        $business->update(['status' => $rule['to']]);
        $this->recordStatus($business, $from, $rule['to'], $reason, $actor);
        $this->audit->log('platform.business_'.$action, $business, ['status' => $from], ['status' => $rule['to']], ['reason' => $reason],
            businessid: $business->businessid, userId: $actor->id);
        $this->notifier->toBusinessOwner($business->businessid, new BusinessStatusChanged($business, $rule['to'], $reason));
    }

    /**
     * Transfer ownership. The new owner becomes business.userid + Owner member;
     * the previous owner is kept as a Worker member or removed.
     */
    public function transferOwnership(Business $business, User $newOwner, bool $keepPreviousAsMember, string $reason, User $actor): void
    {
        $previous = $business->owner;
        if ($previous && $previous->id === $newOwner->id) {
            throw new RuntimeException(__('This user already owns the business.'));
        }
        if (app(PlatformAccess::class)->isPlatformUser($newOwner) && $newOwner->businesses()->count() === 0 && $newOwner->role === 'admin') {
            throw new RuntimeException(__('Legacy platform administrator accounts cannot own businesses.'));
        }

        DB::transaction(function () use ($business, $newOwner, $previous, $keepPreviousAsMember) {
            $business->update(['userid' => $newOwner->id]);
            BusinessMembership::updateOrCreate(
                ['businessid' => $business->businessid, 'user_id' => $newOwner->id],
                ['role' => 'Owner', 'status' => 'Active', 'source' => 'owner'],
            );
            AccessRight::where('businessid', $business->businessid)->where('userid', $newOwner->id)->delete();

            if ($previous) {
                if ($keepPreviousAsMember) {
                    BusinessMembership::updateOrCreate(
                        ['businessid' => $business->businessid, 'user_id' => $previous->id],
                        ['role' => 'Worker', 'status' => 'Active', 'source' => 'created'],
                    );
                } else {
                    BusinessMembership::where('businessid', $business->businessid)->where('user_id', $previous->id)->delete();
                    if ($previous->businessid === $business->businessid) {
                        $fallback = Business::where('userid', $previous->id)->value('businessid');
                        $previous->forceFill(['businessid' => $fallback ?? 'MB000000'])->save();
                    }
                }
            }
            if (in_array($newOwner->businessid, [BusinessIdGenerator::PLACEHOLDER, 'MB000000', ''], true)) {
                $newOwner->forceFill(['businessid' => $business->businessid])->save();
            }
        });

        $this->audit->log('platform.ownership_transferred', $business, ['owner' => $previous?->id], ['owner' => $newOwner->id],
            ['reason' => $reason, 'previous_kept' => $keepPreviousAsMember], businessid: $business->businessid, userId: $actor->id);
    }

    public function recordStatus(Business $business, ?string $from, string $to, ?string $reason, ?User $actor): void
    {
        BusinessStatusHistory::create([
            'businessid' => $business->businessid, 'from_status' => $from, 'to_status' => $to,
            'reason' => $reason, 'changed_by' => $actor?->id,
        ]);
    }

    /**
     * Aggregate-only usage figures (no individual records are exposed).
     *
     * @return array<string, mixed>
     */
    public function usage(Business $business): array
    {
        $bid = $business->businessid;
        $count = fn (string $table) => DB::table($table)->where('businessid', $bid)->count();

        return [
            'members' => BusinessMembership::where('businessid', $bid)->where('status', 'Active')->count(),
            'products' => $count('product'),
            'customers' => $count('customer'),
            'transactions' => $count('transactions'),
            'expenses' => $count('expenses'),
            'bank_accounts' => $count('bank_info'),
            'wakala_agents' => $count('wakala_info'),
            'assets' => $count('asset'),
            'last_transaction_at' => DB::table('transactions')->where('businessid', $bid)->max('created_at'),
            'last_login_at' => User::whereIn('id', BusinessMembership::where('businessid', $bid)->pluck('user_id'))->max('last_login_at'),
            'transactions_30d' => DB::table('transactions')->where('businessid', $bid)->where('created_at', '>=', now()->subDays(30))->count(),
        ];
    }
}
