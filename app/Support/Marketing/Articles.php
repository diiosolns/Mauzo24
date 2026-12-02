<?php

namespace App\Support\Marketing;

/**
 * Articles shown at /blog ("Resources"). Each article is written in English and Kiswahili;
 * the page shows the visitor's language. Blocks: ['h' => heading], ['p' => paragraph], ['ul' => [items]].
 */
final class Articles
{
    public static function all(): array
    {
        return [
            [
                'slug' => 'stock-control-for-small-shops',
                'date' => '2026-11-20',
                'minutes' => 4,
                'tag' => ['en' => 'Stock', 'sw' => 'Stoo'],
                'title' => ['en' => 'Stock control for small shops: five habits that stop losses', 'sw' => 'Udhibiti wa stoo kwa maduka madogo: tabia tano zinazozuia hasara'],
                'excerpt' => [
                    'en' => 'Most shrinkage in small shops is not theft: it is unrecorded sales, wrong counts and expired goods. These five habits fix most of it.',
                    'sw' => 'Hasara nyingi kwenye maduka madogo si wizi: ni mauzo yasiyorekodiwa, hesabu zisizo sahihi na bidhaa zilizoisha muda. Tabia hizi tano zinatatua mengi.',
                ],
                'body' => [
                    'en' => [
                        ['p' => 'If the stock on your shelves never matches the stock in your book, you are not alone. In most small shops the gap comes from a few everyday habits, and each one can be fixed without extra staff.'],
                        ['h' => '1. Record every sale at the moment it happens'],
                        ['p' => 'A sale written down at the end of the day is a sale that is half remembered. Use a POS on a phone or computer so that each sale reduces stock immediately and the receipt is printed or sent on WhatsApp.'],
                        ['h' => '2. Receive goods against the supplier\'s delivery'],
                        ['p' => 'Count what arrives before the supplier leaves and record the goods receipt with the real quantities and costs. Short deliveries are found at the door, not a month later.'],
                        ['h' => '3. Give every adjustment a reason'],
                        ['p' => 'Damaged, expired, used in the shop, found during a count: when every change has a reason and a name, patterns appear quickly — and so do mistakes.'],
                        ['h' => '4. Count a little, often'],
                        ['p' => 'You do not need to close the shop for a full count. Count one shelf or one category each week, post the differences, and the whole shop is checked every month.'],
                        ['h' => '5. Watch low stock and expiry dates'],
                        ['p' => 'Set a minimum level for fast movers and an alert period for goods that expire. Re-order before customers find empty shelves, and sell older batches first.'],
                        ['p' => 'Mauzo24 does all five: POS sales update stock instantly, goods receipts record what really arrived, adjustments need a reason, stock counts post the differences, and alerts warn you about low stock and expiry.'],
                    ],
                    'sw' => [
                        ['p' => 'Kama stoo iliyo kwenye rafu haiendani kamwe na stoo iliyo kwenye daftari lako, hauko peke yako. Kwenye maduka mengi madogo pengo hilo linatokana na tabia chache za kila siku, na kila moja inaweza kurekebishwa bila kuongeza wafanyakazi.'],
                        ['h' => '1. Rekodi kila mauzo wakati yanapofanyika'],
                        ['p' => 'Mauzo yanayoandikwa mwisho wa siku ni mauzo yanayokumbukwa nusu. Tumia POS kwenye simu au kompyuta ili kila mauzo yapunguze stoo papo hapo na risiti ichapishwe au itumwe kwa WhatsApp.'],
                        ['h' => '2. Pokea bidhaa ukilinganisha na mzigo wa msambazaji'],
                        ['p' => 'Hesabu kilichofika kabla msambazaji hajaondoka na urekodi upokeaji kwa idadi na gharama halisi. Upungufu unagunduliwa mlangoni, si mwezi mmoja baadaye.'],
                        ['h' => '3. Kila marekebisho yawe na sababu'],
                        ['p' => 'Iliyoharibika, iliyoisha muda, iliyotumika dukani, iliyopatikana wakati wa kuhesabu: kila badiliko likiwa na sababu na jina, mwenendo unaonekana haraka — na makosa pia.'],
                        ['h' => '4. Hesabu kidogo, mara kwa mara'],
                        ['p' => 'Huhitaji kufunga duka ili kuhesabu kila kitu. Hesabu rafu moja au kundi moja kila wiki, weka tofauti, na duka zima litakaguliwa kila mwezi.'],
                        ['h' => '5. Fuatilia stoo ndogo na tarehe za kuisha muda'],
                        ['p' => 'Weka kiwango cha chini kwa bidhaa zinazotoka haraka na muda wa tahadhari kwa bidhaa zinazoisha muda. Agiza kabla wateja hawajakuta rafu tupu, na uuze mizigo ya zamani kwanza.'],
                        ['p' => 'Mauzo24 inafanya yote matano: mauzo ya POS yanasasisha stoo papo hapo, upokeaji unarekodi kilichofika kweli, marekebisho yanahitaji sababu, hesabu za stoo zinaweka tofauti, na tahadhari zinakuonya kuhusu stoo ndogo na bidhaa zinazoisha muda.'],
                    ],
                ],
            ],
            [
                'slug' => 'know-your-real-profit',
                'date' => '2026-11-10',
                'minutes' => 3,
                'tag' => ['en' => 'Money', 'sw' => 'Fedha'],
                'title' => ['en' => 'Cash in the drawer is not profit: how to know what you really earn', 'sw' => 'Fedha kwenye droo si faida: jinsi ya kujua unachopata kweli'],
                'excerpt' => [
                    'en' => 'A busy day can still lose money. Separate sales, cost of goods and expenses, and your real profit becomes clear.',
                    'sw' => 'Siku yenye shughuli nyingi bado inaweza kupata hasara. Tenganisha mauzo, gharama za bidhaa na matumizi, na faida yako halisi itaonekana wazi.',
                ],
                'body' => [
                    'en' => [
                        ['p' => 'Many owners judge the day by the cash in the drawer. But that cash includes money for the next stock order, debts customers paid back, and sometimes the owner\'s own top-up. Profit is something else.'],
                        ['h' => 'Three numbers you need'],
                        ['ul' => ['Sales: what customers bought, whether they paid now or on credit.', 'Cost of goods sold: what those goods cost you to buy or make.', 'Operating expenses: rent, salaries, electricity, transport, airtime.']],
                        ['p' => 'Gross profit is sales minus the cost of goods sold. Net profit is gross profit minus operating expenses. If net profit is small while the shop is busy, prices may be too low or costs too high.'],
                        ['h' => 'Keep business and personal money apart'],
                        ['p' => 'Record money you take out for yourself as drawings, and money you put in as capital. Otherwise expenses and profit are mixed with family spending and the numbers stop meaning anything.'],
                        ['h' => 'Look at credit sales separately'],
                        ['p' => 'Selling on credit grows sales but not cash. Follow what customers owe and how old the debts are, and set a credit limit for each customer.'],
                        ['p' => 'In Mauzo24 the dashboard shows sales, gross profit, expenses and net profit for any period, with receivables and payables beside them — calculated from your own records.'],
                    ],
                    'sw' => [
                        ['p' => 'Wamiliki wengi hupima siku kwa fedha iliyo kwenye droo. Lakini fedha hiyo inajumuisha pesa ya kuagiza mzigo ujao, madeni ambayo wateja walilipa, na wakati mwingine nyongeza ya mmiliki mwenyewe. Faida ni kitu kingine.'],
                        ['h' => 'Namba tatu unazohitaji'],
                        ['ul' => ['Mauzo: walichonunua wateja, wawe wamelipa sasa au kwa mkopo.', 'Gharama ya bidhaa zilizouzwa: bei uliyonunua au kutengeneza bidhaa hizo.', 'Matumizi ya uendeshaji: kodi ya pango, mishahara, umeme, usafiri, vocha.']],
                        ['p' => 'Faida ghafi ni mauzo kutoa gharama ya bidhaa zilizouzwa. Faida halisi ni faida ghafi kutoa matumizi ya uendeshaji. Kama faida halisi ni ndogo wakati duka lina wateja wengi, huenda bei ziko chini sana au gharama ziko juu sana.'],
                        ['h' => 'Tenganisha fedha za biashara na za binafsi'],
                        ['p' => 'Rekodi fedha unazochukua kwa matumizi yako kama michango ya mmiliki iliyotolewa, na fedha unazoweka kama mtaji. Vinginevyo matumizi na faida vinachanganyika na matumizi ya familia na namba zinapoteza maana.'],
                        ['h' => 'Angalia mauzo ya mkopo peke yake'],
                        ['p' => 'Kuuza kwa mkopo kunaongeza mauzo lakini si fedha taslimu. Fuatilia wateja wanadaiwa kiasi gani na madeni yana umri gani, na weka kikomo cha mkopo kwa kila mteja.'],
                        ['p' => 'Kwenye Mauzo24 dashibodi inaonyesha mauzo, faida ghafi, matumizi na faida halisi kwa kipindi chochote, pamoja na madeni ya wateja na unayodaiwa — vimekokotolewa kutoka kwenye kumbukumbu zako mwenyewe.'],
                    ],
                ],
            ],
            [
                'slug' => 'roles-for-your-staff',
                'date' => '2026-10-28',
                'minutes' => 3,
                'tag' => ['en' => 'Staff', 'sw' => 'Wafanyakazi'],
                'title' => ['en' => 'Give each employee the right access — and nothing more', 'sw' => 'Mpe kila mfanyakazi ruhusa sahihi — na si zaidi'],
                'excerpt' => [
                    'en' => 'Cashiers sell, storekeepers receive goods, accountants see the books. Clear roles protect both the business and honest staff.',
                    'sw' => 'Wauzaji wanauza, watunza stoo wanapokea bidhaa, wahasibu wanaona hesabu. Majukumu yaliyo wazi yanalinda biashara na wafanyakazi waaminifu.',
                ],
                'body' => [
                    'en' => [
                        ['p' => 'When everyone uses the owner\'s login, nobody can tell who changed a price or deleted a sale. Separate accounts with the right permissions solve this.'],
                        ['h' => 'Start from the job, not the person'],
                        ['ul' => ['Cashier: sell, take payments, print receipts.', 'Inventory officer: receive goods, adjust and count stock.', 'Accountant: expenses, banking, reports — no selling.', 'Manager: approvals for discounts, credit sales and expenses.']],
                        ['h' => 'Approvals for the risky actions'],
                        ['p' => 'Large discounts, sales on credit and expenses can wait for a manager\'s approval. Staff keep working; the owner keeps control.'],
                        ['h' => 'Nothing disappears'],
                        ['p' => 'Mistakes are corrected with a reversal that keeps the original record, and every change is written to an audit log with the user and the time.'],
                        ['p' => 'Mauzo24 comes with ready-made roles (manager, cashier, inventory officer, accountant, purchasing officer, read-only) and lets owners build their own from individual permissions.'],
                    ],
                    'sw' => [
                        ['p' => 'Kila mtu akitumia akaunti ya mmiliki, hakuna anayeweza kujua nani alibadilisha bei au alifuta mauzo. Akaunti tofauti zenye ruhusa sahihi zinatatua hili.'],
                        ['h' => 'Anza na kazi, si mtu'],
                        ['ul' => ['Muuzaji: kuuza, kupokea malipo, kuchapisha risiti.', 'Afisa wa stoo: kupokea bidhaa, kurekebisha na kuhesabu stoo.', 'Mhasibu: matumizi, benki, ripoti — hauzi.', 'Meneja: kuidhinisha punguzo, mauzo ya mkopo na matumizi.']],
                        ['h' => 'Idhini kwa vitendo vyenye hatari'],
                        ['p' => 'Punguzo kubwa, mauzo ya mkopo na matumizi yanaweza kusubiri idhini ya meneja. Wafanyakazi wanaendelea na kazi; mmiliki anabaki na udhibiti.'],
                        ['h' => 'Hakuna kinachopotea'],
                        ['p' => 'Makosa yanasahihishwa kwa ubatilishaji unaohifadhi kumbukumbu ya awali, na kila badiliko linaandikwa kwenye kumbukumbu za ukaguzi pamoja na mtumiaji na muda.'],
                        ['p' => 'Mauzo24 inakuja na majukumu yaliyo tayari (meneja, muuzaji, afisa wa stoo, mhasibu, afisa wa manunuzi, kusoma tu) na inawaruhusu wamiliki kuunda yao wenyewe kutoka kwa ruhusa moja moja.'],
                    ],
                ],
            ],
        ];
    }

    public static function find(string $slug): ?array
    {
        foreach (self::all() as $a) {
            if ($a['slug'] === $slug) {
                return $a;
            }
        }

        return null;
    }

    /** Pick the visitor's language, falling back to English. */
    public static function local(array $value): mixed
    {
        return $value[app()->getLocale()] ?? $value['en'];
    }
}
