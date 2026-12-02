<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Platform → Documentation: the system and API documents shipped in docs/, rendered for
 * platform staff. Only files on the list below can be opened (no paths from the URL).
 */
class DocumentationController extends Controller
{
    /** slug => [file under docs/, title, group] */
    public const DOCS = [
        'user-manual' => ['USER_MANUAL.md', 'User manual', 'Guides'],
        'admin-manual' => ['ADMIN_MANUAL.md', 'Administrator manual', 'Guides'],
        'installation' => ['INSTALLATION.md', 'Installation', 'Guides'],
        'deployment' => ['DEPLOYMENT.md', 'Deployment (cPanel)', 'Guides'],
        'database-migration' => ['DATABASE_MIGRATION.md', 'Database migration', 'Guides'],
        'backup-and-recovery' => ['BACKUP_AND_RECOVERY.md', 'Backup and recovery', 'Guides'],
        'release-notes' => ['RELEASE_NOTES.md', 'Release notes', 'Release'],
        'known-limitations' => ['KNOWN_LIMITATIONS.md', 'Known limitations', 'Release'],
        'final-completion-report' => ['FINAL_COMPLETION_REPORT.md', 'Final completion report', 'Release'],
        'approvals-required' => ['APPROVALS_REQUIRED.md', 'Decisions awaiting approval', 'Release'],
        'architecture' => ['ARCHITECTURE.md', 'Architecture', 'Technical'],
        'database-compatibility' => ['DATABASE_COMPATIBILITY.md', 'Database compatibility', 'Technical'],
        'module-inventory' => ['MODULE_INVENTORY.md', 'Module inventory', 'Technical'],
        'system-audit' => ['SYSTEM_AUDIT.md', 'System audit', 'Technical'],
        'test-results' => ['TEST_RESULTS.md', 'Test results', 'Technical'],
        'development-progress' => ['DEVELOPMENT_PROGRESS.md', 'Development progress', 'Technical'],
        'phase-01' => ['PHASE_01_SUMMARY.md', 'Phase 1 — Foundation', 'Phase reports'],
        'phase-02' => ['PHASE_02_REPORT.md', 'Phase 2 — Platform administration', 'Phase reports'],
        'phase-03' => ['PHASE_03_REPORT.md', 'Phase 3 — Roles and permissions', 'Phase reports'],
        'phase-04' => ['PHASE_04_REPORT.md', 'Phase 4 — Dashboard and analytics', 'Phase reports'],
        'phase-05' => ['PHASE_05_REPORT.md', 'Phase 5 — Business operations', 'Phase reports'],
        'phase-06' => ['PHASE_06_REPORT.md', 'Phase 6 — Documents', 'Phase reports'],
        'phase-07' => ['PHASE_07_REPORT.md', 'Phase 7 — Reports and exports', 'Phase reports'],
        'phase-08' => ['PHASE_08_REPORT.md', 'Phase 8 — Languages and themes', 'Phase reports'],
        'phase-09' => ['PHASE_09_REPORT.md', 'Phase 9 — REST API', 'Phase reports'],
        'phase-10' => ['PHASE_10_REPORT.md', 'Phase 10 — Quality and deployment', 'Phase reports'],
        // API (docs/api)
        'api' => ['api/README.md', 'API guide', 'API'],
        'api-endpoints' => ['api/ENDPOINTS.md', 'API endpoints', 'API'],
    ];

    /** Machine-readable API files offered as downloads: key => [file, download name]. */
    public const DOWNLOADS = [
        'openapi' => ['api/openapi.json', 'mauzo24-openapi.json'],
        'postman' => ['api/mauzo24-api.postman_collection.json', 'mauzo24-api.postman_collection.json'],
    ];

    public function index()
    {
        $groups = [];
        foreach (self::DOCS as $slug => [$file, $title, $group]) {
            if ($group === 'API' || ! is_file(base_path('docs/'.$file))) {
                continue;
            }
            $groups[$group][] = ['slug' => $slug, 'title' => $title, 'updated' => filemtime(base_path('docs/'.$file)), 'summary' => $this->summary($file)];
        }

        return view('platform.docs.index', ['groups' => $groups]);
    }

    public function show(string $doc)
    {
        abort_unless(isset(self::DOCS[$doc]), 404);
        [$file, $title, $group] = self::DOCS[$doc];
        $path = base_path('docs/'.$file);
        abort_unless(is_file($path), 404);

        [$html, $toc] = $this->render((string) file_get_contents($path), $file);

        return view('platform.docs.show', [
            'slug' => $doc, 'title' => $title, 'group' => $group, 'html' => $html, 'toc' => $toc,
            'updated' => filemtime($path), 'isApi' => $group === 'API',
            'downloads' => $group === 'API' ? $this->downloads() : [],
        ]);
    }

    public function api()
    {
        return $this->show('api');
    }

    public function download(string $file): BinaryFileResponse
    {
        abort_unless(isset(self::DOWNLOADS[$file]), 404);
        [$rel, $name] = self::DOWNLOADS[$file];
        $path = base_path('docs/'.$rel);
        abort_unless(is_file($path), 404);

        return response()->download($path, $name, ['Content-Type' => 'application/json']);
    }

    /** @return list<array{key: string, name: string, size: int}> */
    private function downloads(): array
    {
        $out = [];
        foreach (self::DOWNLOADS as $key => [$rel, $name]) {
            if (is_file(base_path('docs/'.$rel))) {
                $out[] = ['key' => $key, 'name' => $name, 'size' => filesize(base_path('docs/'.$rel))];
            }
        }

        return $out;
    }

    /**
     * Markdown → HTML (GitHub flavour: tables, task lists). Raw HTML in the files is escaped and
     * unsafe links are dropped. Links between documents point at their pages here; headings get ids
     * for the table of contents.
     *
     * @return array{0: string, 1: list<array{level: int, id: string, text: string}>}
     */
    private function render(string $markdown, string $file): array
    {
        $html = Str::markdown($markdown, ['html_input' => 'escape', 'allow_unsafe_links' => false]);

        // Links to other documents (e.g. "DEPLOYMENT.md", "docs/api/README.md", "../ARCHITECTURE.md#2").
        $byFile = [];
        foreach (self::DOCS as $slug => [$f]) {
            $byFile[strtolower($f)] = $slug;
        }
        $dir = dirname($file) === '.' ? '' : dirname($file).'/';
        $html = preg_replace_callback('/href="([^"#:]+\.(md|json))(#[^"]*)?"/i', function ($m) use ($byFile, $dir) {
            $target = strtolower(ltrim(preg_replace('#^(\./)?(docs/)?#', '', $this->resolve($dir, html_entity_decode($m[1]))), '/'));
            foreach (self::DOWNLOADS as $key => [$rel]) {
                if (strtolower($rel) === $target) {
                    return 'href="'.e(route('platform.docs.download', $key)).'"';
                }
            }

            return isset($byFile[$target]) ? 'href="'.e(route('platform.docs.show', $byFile[$target])).($m[3] ?? '').'"' : $m[0];
        }, $html);

        // Heading ids + table of contents (h2 and h3).
        $toc = [];
        $used = [];
        $html = preg_replace_callback('/<h([23])>(.*?)<\/h\1>/s', function ($m) use (&$toc, &$used) {
            $text = trim(html_entity_decode(strip_tags($m[2])));
            $id = Str::slug($text) ?: 'section';
            $base = $id;
            for ($i = 2; isset($used[$id]); $i++) {
                $id = $base.'-'.$i;
            }
            $used[$id] = true;
            $toc[] = ['level' => (int) $m[1], 'id' => $id, 'text' => $text];

            return '<h'.$m[1].' id="'.$id.'">'.$m[2].'</h'.$m[1].'>';
        }, $html);

        // Tables scroll on small screens.
        $html = str_replace(['<table>', '</table>'], ['<div class="m24-doc-table"><table class="table table-sm">', '</table></div>'], $html);

        return [$html, $toc];
    }

    private function resolve(string $dir, string $link): string
    {
        $parts = [];
        foreach (explode('/', $dir.$link) as $seg) {
            if ($seg === '..') {
                array_pop($parts);
            } elseif ($seg !== '' && $seg !== '.') {
                $parts[] = $seg;
            }
        }

        return implode('/', $parts);
    }

    /** First paragraph of plain text under the title, for the index cards. */
    private function summary(string $file): string
    {
        foreach (preg_split('/\R\R+/', (string) file_get_contents(base_path('docs/'.$file))) as $block) {
            $block = trim($block);
            if ($block === '' || preg_match('/^(#|\||>|-|\*|```|<)/', $block)) {
                continue;
            }

            return Str::limit(trim(preg_replace('/[*_`\[\]]|\(([^)]*)\)/', '', preg_replace('/\s+/', ' ', $block))), 170);
        }

        return '';
    }
}
