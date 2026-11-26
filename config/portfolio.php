<?php
return [
    'admin_name'=>env('DEMO_ADMIN_NAME','Portfolio Administrator'),
    'admin_email'=>env('DEMO_ADMIN_EMAIL'),
    'admin_password'=>env('DEMO_ADMIN_PASSWORD'),
    'fields'=>[
        'site_name'=>'Website name','hero_heading'=>'Hero heading','hero_description'=>'Hero description',
        'about_heading'=>'About heading','about_description'=>'About description',
        'years_experience'=>'Years of experience (demo)','projects_completed'=>'Completed projects (demo)',
        'contact_email'=>'Contact email','contact_phone'=>'Contact phone','address'=>'Address',
        'github_url'=>'GitHub URL','linkedin_url'=>'LinkedIn URL','instagram_url'=>'Instagram URL',
        'footer_content'=>'Footer content','seo_title'=>'Default SEO title','seo_description'=>'Default SEO description',
    ],
    'images'=>['logo'=>'Website logo','favicon'=>'Favicon','hero_image'=>'Hero image','about_image'=>'About image'],
];
