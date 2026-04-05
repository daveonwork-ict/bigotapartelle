<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\BlogCategoryRequest;
use App\Http\Requests\BlogRequest;
use App\Http\Requests\CorePageRequest;
use App\Http\Requests\FaqRequest;
use App\Http\Requests\FeatureRequest;
use App\Http\Requests\HowItWorkRequest;
use App\Http\Requests\TestimonialRequest;
use App\Models\Blog;
use App\Models\BlogCategory;
use App\Models\FileManager;
use App\Services\CorePageService;
use App\Services\FaqService;
use App\Services\FeatureService;
use App\Services\HowItWorkService;
use App\Services\TestimonialService;
use App\Traits\ResponseTrait;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FrontendController extends Controller
{
    use ResponseTrait;

    public function sectionSetting()
    {
        $data['pageTitle'] = __('Section Show/Hide');
        $data['subHomeSectionSettingActiveClass'] = 'active';

        return view('admin.frontend.section-settings')->with($data);
    }

    public function featureIndex()
    {
        $featureService = new FeatureService();
        $data['pageTitle'] = __('Amazing Features');
        $data['subFeatureActiveClass'] = 'active';
        $data['features'] = $featureService->getAll();

        return view('admin.frontend.feature')->with($data);
    }

    public function featureStore(FeatureRequest $request)
    {
        return (new FeatureService())->store($request);
    }

    public function featureGetInfo(Request $request)
    {
        return (new FeatureService())->getInfo($request->id);
    }

    public function featureDestroy($id)
    {
        return (new FeatureService())->delete($id);
    }

    public function howItWorkIndex()
    {
        $howItWorkService = new HowItWorkService();
        $data['pageTitle'] = __('How It Work');
        $data['subHowItWorkActiveClass'] = 'active';
        $data['howItWorks'] = $howItWorkService->getAll();

        return view('admin.frontend.how-it-work')->with($data);
    }

    public function howItWorkStore(HowItWorkRequest $request)
    {
        return (new HowItWorkService())->store($request);
    }

    public function howItWorkGetInfo(Request $request)
    {
        return (new HowItWorkService())->getInfo($request->id);
    }

    public function howItWorkDestroy($id)
    {
        return (new HowItWorkService())->delete($id);
    }

    public function testimonialsIndex()
    {
        $testimonialService = new TestimonialService();
        $data['pageTitle'] = __('Testimonials');
        $data['subTestimonialsActiveClass'] = 'active';
        $data['testimonials'] = $testimonialService->getAll();

        return view('admin.frontend.testimonial')->with($data);
    }

    public function testimonialsStore(TestimonialRequest $request)
    {
        return (new TestimonialService())->store($request);
    }

    public function testimonialsGetInfo(Request $request)
    {
        return (new TestimonialService())->getInfo($request->id);
    }

    public function testimonialsDestroy($id)
    {
        return (new TestimonialService())->delete($id);
    }

    public function faqIndex()
    {
        $faqService = new FaqService();
        $data['pageTitle'] = __('Faq');
        $data['subFaqActiveClass'] = 'active';
        $data['faqs'] = $faqService->getAll();

        return view('admin.frontend.faq')->with($data);
    }

    public function faqStore(FaqRequest $request)
    {
        return (new FaqService())->store($request);
    }

    public function faqGetInfo(Request $request)
    {
        return (new FaqService())->getInfo($request->id);
    }

    public function faqDestroy($id)
    {
        return (new FaqService())->delete($id);
    }

    public function corePageIndex()
    {
        $corePageService = new CorePageService();
        $data['pageTitle'] = __('Advance Feature');
        $data['subCorePageActiveClass'] = 'active';
        $data['corePages'] = $corePageService->getAll();

        return view('admin.frontend.core-page')->with($data);
    }

    public function corePageStore(CorePageRequest $request)
    {
        return (new CorePageService())->store($request);
    }

    public function corePageGetInfo(Request $request)
    {
        return (new CorePageService())->getInfo($request->id);
    }

    public function corePageDestroy($id)
    {
        return (new CorePageService())->delete($id);
    }

    public function blogCategoryIndex()
    {
        $data['pageTitle'] = __('Blog Category');
        $data['subBlogCategoryActiveClass'] = 'active';
        $data['blogCategory'] = BlogCategory::orderByDesc('id')->get();

        return view('admin.frontend.blog.categories.index')->with($data);
    }

    public function blogCategoryStore(BlogCategoryRequest $request)
    {
        try {
            $category = $request->id ? BlogCategory::findOrFail($request->id) : new BlogCategory();
            $slug = getSlug($request->name);
            $slugExists = BlogCategory::where('slug', $slug)
                ->when($request->id, function ($query) use ($request) {
                    $query->where('id', '!=', $request->id);
                })->exists();

            $category->name = $request->name;
            $category->slug = $slugExists ? $slug . '-' . time() : $slug;
            $category->status = $request->status;
            $category->save();

            $message = $request->id ? __(UPDATED_SUCCESSFULLY) : __(CREATED_SUCCESSFULLY);
            return $this->success([], $message);
        } catch (Exception $e) {
            $message = getErrorMessage($e, $e->getMessage());
            return $this->error([], $message);
        }
    }

    public function blogCategoryGetInfo(Request $request)
    {
        return BlogCategory::findOrFail($request->id);
    }

    public function blogCategoryDestroy($id)
    {
        try {
            BlogCategory::findOrFail($id)->delete();
            return redirect()->back()->with('success', __(DELETED_SUCCESSFULLY));
        } catch (Exception $e) {
            return redirect()->back()->with('error', __(SOMETHING_WENT_WRONG));
        }
    }

    public function blogIndex()
    {
        $data['pageTitle'] = __('Blog');
        $data['subBlogActiveClass'] = 'active';
        $data['blogCategory'] = BlogCategory::where('status', ACTIVE)->orderBy('name')->get();
        $data['blog'] = Blog::with('blogCategory')->orderByDesc('id')->get();

        return view('admin.frontend.blog.index')->with($data);
    }

    public function blogStore(BlogRequest $request)
    {
        DB::beginTransaction();
        try {
            $blog = $request->id ? Blog::findOrFail($request->id) : new Blog();
            $slug = getSlug($request->title);
            $slugExists = Blog::where('slug', $slug)
                ->when($request->id, function ($query) use ($request) {
                    $query->where('id', '!=', $request->id);
                })->exists();

            $blog->title = $request->title;
            $blog->slug = $slugExists ? $slug . '-' . time() : $slug;
            $blog->details = $request->details;
            $blog->publish_date = $request->publish_date;
            $blog->blog_category_id = $request->blog_category_id;
            $blog->status = $request->status;
            $blog->save();

            if ($request->hasFile('image')) {
                $file = FileManager::where('origin_type', 'App\Models\Blog')->where('origin_id', $blog->id)->first();

                if ($file) {
                    $file->removeFile();
                    $upload = $file->updateUpload($file->id, 'Blog', $request->image);
                } else {
                    $file = new FileManager();
                    $upload = $file->upload('Blog', $request->image);
                }

                if ($upload['status']) {
                    $upload['file']->origin_id = $blog->id;
                    $upload['file']->origin_type = 'App\Models\Blog';
                    $upload['file']->save();
                } else {
                    throw new Exception($upload['message']);
                }
            }

            DB::commit();
            $message = $request->id ? __(UPDATED_SUCCESSFULLY) : __(CREATED_SUCCESSFULLY);
            return $this->success([], $message);
        } catch (Exception $e) {
            DB::rollBack();
            $message = getErrorMessage($e, $e->getMessage());
            return $this->error([], $message);
        }
    }

    public function blogGetInfo(Request $request)
    {
        return Blog::findOrFail($request->id);
    }

    public function blogDestroy($id)
    {
        try {
            Blog::findOrFail($id)->delete();
            return redirect()->back()->with('success', __(DELETED_SUCCESSFULLY));
        } catch (Exception $e) {
            return redirect()->back()->with('error', __(SOMETHING_WENT_WRONG));
        }
    }
}
