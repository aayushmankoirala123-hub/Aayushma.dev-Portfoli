<?php

namespace App\Console\Commands;

use App\Certificates;
use App\Notes;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Vite;

#[Signature('portfolio:publish {--worker : Render the online print pages separately for Cloudflare}')]
#[Description('Render the public portfolio into docs/ for GitHub Pages')]
class PublishPortfolio extends Command
{
    /**
     * Only public markup goes online. Pickup records always stay out of the published dashboard.
     */
    private const array PAGES = [
        'home' => 'welcome',
        'project' => 'Project',
        'skills' => 'Skills',
        'certificates' => 'Certificates',
        'notes' => 'Notes',
        'about' => 'About',
        'contact' => 'contact',
        'lab-prints.create' => 'lab-prints.online-booking',
        'dashboard' => 'lab-prints.online-desk',
        'admin' => 'lab-prints.online-desk',
    ];

    public function handle(): int
    {
        if (Vite::isRunningHot() || ! is_file(public_path('build/manifest.json'))) {
            $this->error('Stop the Vite development server, then run npm run pages.');

            return self::FAILURE;
        }

        $domain = trim(File::get(base_path('CNAME')));
        $site = 'https://'.$domain.'/';
        config(['portfolio.static' => true, 'portfolio.url' => $site]);
        if ($this->option('worker')) {
            config(['portfolio.online_prints' => true]);
            $output = Storage::build([
                'driver' => 'local',
                'root' => config('portfolio.worker_path', resource_path('cloudflare/.wrangler/site')),
                'throw' => true,
            ]);

            foreach (['dashboard', 'admin', 'lab-prints.create'] as $name) {
                $route = Route::getRoutes()->getByName($name);
                request()->setRouteResolver(fn () => $route);
                $folder = $this->folder($name);
                $output->put($folder.'index.html', $this->relativeLinks(view(self::PAGES[$name])->render(), $folder));
            }

            $output->put('admin/pickups/index.html', $this->relativeLinks(
                view('lab-prints.online-desk', ['local' => true])->render(), 'admin/pickups/'
            ));
            $output->put('_headers', File::get(base_path('docs/_headers')));
            $this->info('Online print pages ready. The GitHub Pages build was left unchanged.');

            return self::SUCCESS;
        }

        $output = Storage::build([
            'driver' => 'local',
            'root' => config('portfolio.publish_path', base_path('docs')),
            'visibility' => 'public',
            'throw' => true,
        ]);

        $output->put('CNAME', $domain);
        $output->put('.nojekyll', '');
        // GitHub Pages serves folders directly, so /welcome/ needs its own redirect.
        $output->put('welcome/index.html', view('welcome-redirect')->render());
        foreach (['favicon.ico', 'favicon.svg', 'licenses.txt', 'share.png'] as $asset) {
            $output->put($asset, File::get(public_path($asset)));
        }

        // Vite adds a version to each filename. Copy just this build's files.
        foreach (File::json(public_path('build/manifest.json')) as $entry) {
            $file = 'build/'.$entry['file'];
            $output->put($file, File::get(public_path($file)));
        }

        foreach (Certificates::photos() as $photo) {
            $output->put('certificates/photos/'.$photo['filename'], File::get($photo['path']));
        }

        foreach (Notes::all() as $note) {
            $output->put('notes/files/'.$note['file'], fopen($note['path'], 'rb'));
        }

        $locations = [];
        foreach (self::PAGES as $name => $view) {
            $route = Route::getRoutes()->getByName($name);
            request()->setRouteResolver(fn () => $route);
            $folder = $this->folder($name);
            $html = view($view)->render();
            $output->put($folder.'index.html', $this->relativeLinks($html, $folder));
            if (! in_array($name, ['admin', 'dashboard'], true)) {
                $locations[] = '<url><loc>'.$site.$folder.'</loc></url>';
            }
        }

        // Keep phone-only records accessible at a stable URL after cloud sync is enabled.
        $output->put('admin/pickups/index.html', $this->relativeLinks(
            view('lab-prints.online-desk', ['local' => true])->render(), 'admin/pickups/'
        ));

        $output->put('sitemap.xml', '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n"
            .implode("\n", $locations)."\n</urlset>\n");
        $output->put('robots.txt', "User-agent: *\nAllow: /\nSitemap: ".$site."sitemap.xml\n");
        $this->info('Portfolio ready in docs/. Commit and push the updated files to publish.');

        return self::SUCCESS;
    }

    private function folder(string $name): string
    {
        $path = trim(route($name, absolute: false), '/');

        return $path === '' ? '' : $path.'/';
    }

    /**
     * Relative navigation works on the project URL and the custom domain.
     * Search engines still receive the full HTTPS URL in the page metadata.
     */
    private function relativeLinks(string $html, string $folder): string
    {
        $root = $folder === '' ? './' : str_repeat('../', substr_count($folder, '/'));
        $html = strtr($html, [
            asset('build').'/' => $root.'build/',
            asset('favicon.svg') => $root.'favicon.svg',
        ]);
        $links = [];
        foreach (array_keys(self::PAGES) as $name) {
            $links['href="'.route($name).'"'] = 'href="'.$root.$this->folder($name).'"';
        }

        $html = preg_replace_callback('/<a\b[^>]*>/', fn (array $match): string => strtr($match[0], $links), $html);

        return preg_replace('/[ \t]+$/m', '', $html);
    }
}
