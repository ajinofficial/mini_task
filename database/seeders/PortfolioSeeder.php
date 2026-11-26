<?php
namespace Database\Seeders;
use App\Models\{Category,Project,Service,Setting,User};
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
class PortfolioSeeder extends Seeder
{
    public function run(): void {
        foreach (['Web Development','WordPress','E-commerce','SaaS Applications','UI/UX Design'] as $i=>$name) Category::firstOrCreate(['slug'=>Str::slug($name)],['name'=>$name,'sort_order'=>$i,'is_active'=>true,'description'=>'Demonstration '.$name.' projects.']);
        foreach (['Web Development'=>['bi-code-slash','Fast, accessible websites built around your business.'],'WordPress Development'=>['bi-wordpress','Flexible publishing experiences that put you in control.'],'E-commerce Development'=>['bi-bag','Thoughtful shopping experiences, from discovery to checkout.'],'UI/UX Design'=>['bi-bezier2','Clear, considered interfaces people enjoy using.'],'API Integration'=>['bi-braces','Connect your tools and make your systems work together.'],'Website Maintenance'=>['bi-shield-check','Keep your digital presence secure, reliable, and up to date.']] as $title=>[$icon,$description]) Service::firstOrCreate(['title'=>$title],['icon'=>$icon,'short_description'=>$description,'description'=>'We start by understanding your goals, define a focused scope, and test the result before handover.','sort_order'=>Service::count(),'is_active'=>true]);
        foreach (['site_name'=>'NOVA','hero_heading'=>'We turn bold ideas into digital experiences.','hero_description'=>'Strategy, design, and development. We bring it all together to build websites and applications that move your business forward.','about_heading'=>'Good people. Great ideas. Exceptional execution.','about_description'=>'We are a demonstration digital studio that believes the best work happens when curiosity meets craftsmanship. From the first idea to the final line of code, every detail counts.','years_experience'=>'5','projects_completed'=>'24','contact_email'=>'hello@example.com','contact_phone'=>'+91 00000 00000','address'=>'Independent digital studio · Demo content','footer_content'=>'Independent thinking. Thoughtful design. Better digital experiences.','seo_title'=>'NOVA — Thoughtful digital experiences','seo_description'=>'Explore fictional digital projects, services, and case studies in this Laravel assessment portfolio.'] as $key=>$value) Setting::firstOrCreate(['key'=>$key],['value'=>$value]);
        $examples=[
            ['Smart Inventory Management System','SaaS Applications','A clearer view of stock, suppliers, and everyday operations.','Laravel, MySQL, Bootstrap'],
            ['Learning Management System','Web Development','A focused learning space for courses, lessons, and student progress.','Laravel, JavaScript, MySQL'],
            ['Modern E-commerce Platform','E-commerce','A considered storefront that makes finding the right product easy.','Laravel, Bootstrap, MySQL'],
            ['WordPress Business Website','WordPress','An approachable business website with effortless content publishing.','WordPress, PHP, CSS'],
            ['Journal Publishing System','Web Development','A structured submission and review experience for academic publishing.','Laravel, MySQL, JavaScript'],
            ['Resource Management System','SaaS Applications','A shared workspace for planning people, projects, and capacity.','Laravel, MySQL, Bootstrap'],
        ];
        foreach ($examples as $i=>[$title,$category,$short,$tech]) {
            $thumbnail='portfolio/demo-'.Str::slug($title).'.svg';
            if (!Storage::disk('public')->exists($thumbnail)) {
                $svg=file_get_contents(public_path('images/project-placeholder.svg'));
                $colors=[['#ddd5fc','#f4f0ff','#8060df'],['#cce8e5','#effaf5','#328b7e'],['#f7dbcd','#fff5eb','#ce795c'],['#d7e5fa','#f0f5ff','#527fca'],['#eadcf3','#fbf1ff','#9d67be'],['#dae4e9','#f3f9fc','#658897']][$i];
                $svg=str_replace(['#ddd5fc','#f4f0ff','#8060df'],$colors,$svg);
                Storage::disk('public')->put($thumbnail,$svg);
            }
            Project::firstOrCreate(['slug'=>Str::slug($title)],[
            'title'=>$title,'category_id'=>Category::where('name',$category)->firstOrFail()->id,'short_description'=>$short,'thumbnail'=>$thumbnail,
            'description'=>'<p>This fictional demonstration project explores a practical approach to '.strtolower($title).'. The focus is a clear information structure, responsive interfaces, and maintainable application design.</p>',
            'challenges'=>'<p>The example brief required bringing disconnected workflows into a single interface while making everyday tasks easy to understand.</p>',
            'solutions'=>'<p>We organized the application around its most frequent tasks and built reusable components with server-side validation and accessible interactions.</p>',
            'features'=>'<ul><li>Responsive layouts</li><li>Structured content management</li><li>Search and filtering</li><li>Validated forms</li></ul>',
            'results'=>'<p>Illustrative outcome: a coherent prototype demonstrating the proposed workflow. This is fictional assessment content; no commercial results or client endorsements are claimed.</p>',
            'client_name'=>'Fictional demonstration client','technologies'=>array_map('trim',explode(',',$tech)),
            'status'=>$i===5?'draft':'published','is_featured'=>$i<3,'sort_order'=>$i,'published_at'=>$i===5?null:now(),
            ]);
        }
        $email=config('portfolio.admin_email'); $password=config('portfolio.admin_password');
        if ($email && $password) {
            if (strlen($password)<12) throw new \RuntimeException('DEMO_ADMIN_PASSWORD must contain at least 12 characters.');
            $user=User::firstOrNew(['email'=>$email]);
            if (!$user->exists) { $user->name=config('portfolio.admin_name'); $user->password=$password; $user->role='admin'; $user->save(); }
        }
    }
}
