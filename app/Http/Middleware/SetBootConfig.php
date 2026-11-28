<?php

namespace App\Http\Middleware;

use App\Models\AppData;
use App\Traits\BaseTrait;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use File;
class SetBootConfig
{
    use BaseTrait;
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $app_data = AppData::where('id',1)->select(['*'])->first();
        if(!empty($app_data) ) {
            config(['a' => $app_data]);
            // The brand (Anchor Plan): name, domain and contact from .env (SITE_*), see config/site.php.
            $brand = config('site.brand');
            config(['i' => [
                    'service_name' => $brand['name'],
                    'service_tagline' => $brand['tagline'],
                    'service_domain' => $brand['domain'],
                    // folder under public/uploads for admin uploads; stays put when the domain changes
                    'uploads_folder' => env('SITE_UPLOADS_FOLDER', 'domain.com'),
                    'address' => $brand['address'],
                    'mobile_number' => $brand['phone'],
                    'service_email' => $brand['email'],
                    'logo' => url($brand['logo']),
                    'logo_light' => url($brand['logo_light']),
                    'favicon' => url($brand['favicon']),
                ]
            ]);
            foreach (uploadsDir() as $key => $path) {
                if(!is_dir($path)) {
                    File::makeDirectory($path, 0755, true);
                }
            }
        } else {
            die('Something went wrong, contact webmaster, Error code: system 404');
        }
        return $next($request);
    }
}
