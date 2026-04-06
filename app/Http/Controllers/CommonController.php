<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Saas\FrontendController;
use App\Models\Blog;
use App\Models\CorePage;
use App\Models\Listing;
use App\Services\FaqService;
use App\Services\FeatureService;
use App\Services\HowItWorkService;
use App\Services\TestimonialService;
use Exception;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class CommonController extends Controller
{
    public function index()
    {
        if (isAddonInstalled('PROTYSAAS') > 1) {
            $frontendController = new FrontendController;
            return $frontendController->index();
        }

        if (isAddonInstalled('PROTYLISTING') > 0) {
            $featureService = new FeatureService;
            $howItWorkService = new HowItWorkService;
            $faqService = new FaqService;
            $testimonialService = new TestimonialService;

            $data['features'] = $featureService->getActiveAll();
            $data['howItWorks'] = $howItWorkService->getActiveAll();
            $data['faqs'] = $faqService->getActiveAll();
            $data['testimonials'] = $testimonialService->getActiveAll();
            $data['advanceFeature'] = CorePage::where('status', ACTIVE)->orderByDesc('id')->take(4)->get();
            $data['latestBlogs'] = Blog::with('blogCategory')->where('status', ACTIVE)->orderByDesc('publish_date')->take(3)->get();

            $preferredProperties = Listing::with('images')->where('status', LISTING_STATUS_ACTIVE)
                ->where(function ($query) {
                    $query->where('name', 'LIKE', '%Gerona%')
                        ->orWhere('name', 'LIKE', '%Abagon%');
                })
                ->orderByRaw("CASE WHEN name LIKE '%Gerona%' THEN 1 WHEN name LIKE '%Abagon%' THEN 2 ELSE 3 END")
                ->get();

            $data['properties'] = $preferredProperties->isNotEmpty()
                ? $preferredProperties
                : Listing::with('images')->where('status', LISTING_STATUS_ACTIVE)->orderByDesc('id')->take(6)->get();

            return view('saas.frontend.home', $data);
        }

        return redirect()->route('login');
    }

    public function generateInvoice()
    {
        try {
            Artisan::call('generate:invoice');
        } catch (Exception $e) {
            Log::info($e->getMessage());
        }
    }

    public function aboutUs(){

        $testimonialService = new TestimonialService;
        $data['testimonials'] = $testimonialService->getActiveAll();
        $faqService = new FaqService;
        $data['faqs'] = $faqService->getActiveAll();
        $data['advanceFeature'] = CorePage::where('status',ACTIVE)->orderBy('id','DESC')->take(2)->get();

        return view('saas.frontend.about-us',$data);
    }

    public function contactUs(){

        return view('saas.frontend.contact-us');
    }
    public function feature(){

        $faqService = new FaqService;
        $data['faqs'] = $faqService->getActiveAll();
        $data['advanceFeature'] = CorePage::where('status',ACTIVE)->orderBy('id','DESC')->get();

        return view('saas.frontend.feature',$data);
    }

    public function blogList(){

        $faqService = new FaqService;
        $data['faqs'] = $faqService->getActiveAll();
        $data['blogData'] = Blog::with('blogCategory')
            ->where('status', ACTIVE)
            ->orderByDesc('publish_date')
            ->paginate(6);

        return view('saas.frontend.blog-list',$data);
    }
    public function blogDetails($blog_slug){

        $data['blogDetails'] = Blog::with('blogCategory')->where('slug', $blog_slug)->where('status', ACTIVE)->first();
        if (is_null($data['blogDetails'])) {
            abort(404);
        }

        $data['relatedBlog'] = Blog::with('blogCategory')
            ->where('status', ACTIVE)
            ->where('blog_category_id', $data['blogDetails']->blog_category_id)
            ->where('slug', '!=', $data['blogDetails']->slug)
            ->take(3)->get();

        return view('saas.frontend.blog-details',$data);
    }
}
