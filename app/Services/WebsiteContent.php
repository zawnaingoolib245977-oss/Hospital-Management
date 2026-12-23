<?php

namespace App\Services;

use App\Contracts\WebsitePageInterface;
use App\Models\WebsitePage;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class WebsiteContent
{
    public const PAGES = [
        'home' => 'Home',
        'about' => 'About Us',
        'departments' => 'Departments',
        'services' => 'Services',
        'contact' => 'Contact Us',
    ];

    public function __construct(private WebsitePageInterface $pages)
    {
    }

    public function defaults(string $slug): array
    {
        $common = [
            'home' => [
                'hero_eyebrow' => 'Intelligent Healthcare', 'hero_line_one' => 'Healthcare', 'hero_line_two' => 'Designed', 'hero_line_three' => 'Around you',
                'hero_primary_button' => 'Book an Appointment', 'hero_secondary_button' => 'Find a Doctor',
                'about_eyebrow' => 'About ZENVORA', 'about_heading' => 'Care that feels personal, powered by teamwork.',
                'about_description' => 'ZENVORA is built around a simple idea: patients should not have to navigate healthcare alone. Our staff, doctors, and departments work with shared information to support better care.',
                'cta_heading' => 'Your health deserves exceptional care.',
                'cta_description' => "Whether you're scheduling a routine checkup or seeking specialist treatment, ZENVORA makes quality healthcare simpler and more connected.",
                'cta_primary_button' => 'Book Appointment', 'cta_secondary_button' => 'Find a Department',
                'faqs' => [
                    ['question' => 'How do I schedule an appointment?', 'answer' => 'Book online through ZENVORA in a few clicks. You can choose a department, select a doctor, and confirm an available time.'],
                    ['question' => 'Do you accept insurance?', 'answer' => 'Insurance support depends on the hospital policy and provider. Our team can assist you with the information you need before your visit.'],
                    ['question' => 'Can I choose my doctor?', 'answer' => 'Yes. Browse our doctors by department and book directly with the physician you prefer, based on availability.'],
                    ['question' => 'Are walk-ins accepted?', 'answer' => 'Walk-ins may be accepted depending on department availability. Booking ahead helps reduce waiting time.'],
                    ['question' => 'Do specialists coordinate with each other?', 'answer' => 'ZENVORA is designed to support connected care so departments and staff can work from shared patient information.'],
                ],
            ],
            'about' => [
                'hero_eyebrow' => 'About ZENVORA', 'hero_heading' => 'Healthcare Built Around You.',
                'hero_description' => 'At ZENVORA, we believe that better healthcare begins with understanding people. Our commitment is to provide thoughtful, coordinated, and patient-centered healthcare experiences.',
                'hero_button' => 'Book an Appointment', 'hero_secondary_button' => 'Discover Our Story',
                'commitment_eyebrow' => 'Our Commitment', 'commitment_heading' => 'Intelligent Healthcare, Better Tomorrow.',
                'commitment_description' => 'Bringing people, healthcare professionals, and essential hospital services together through a more connected healthcare experience.',
                'who_heading' => 'A Healthcare Experience That Puts People First',
                'who_paragraph_one' => 'ZENVORA is designed around the idea that healthcare should be accessible, coordinated, and centered on the needs of every individual.',
                'mission_heading' => 'Making Better Healthcare Possible',
                'mission_description' => 'Our mission is to support quality, patient-centered healthcare by encouraging compassionate service, effective coordination, and the responsible use of technology in hospital management.',
                'vision_heading' => 'A Smarter, Healthier Tomorrow',
                'vision_description' => 'Our vision is to contribute to a future where people can access coordinated healthcare with confidence.',
            ],
            'departments' => [
                'heading' => 'Expert care across Every major specialty',
                'description' => 'Departments work side by side so patients can find the right care and specialist support.',
            ],
            'services' => [
                'heading' => 'Everything you need for Better health—in one place.',
                'description' => 'ZENVORA connects departments, specialists, and patient services in one coordinated experience.',
                'cards' => [
                    ['title' => 'Comprehensive Care', 'description' => 'Preventive medicine through advanced specialist consultations.'],
                    ['title' => 'Collaborative Doctors', 'description' => 'Specialists work together to build complete treatment plans.'],
                    ['title' => 'Modern Diagnostics', 'description' => 'Laboratory testing and digital imaging with clear reporting.'],
                    ['title' => 'Convenient Scheduling', 'description' => 'Book online and manage appointments from one place.'],
                    ['title' => 'Family Wellness', 'description' => 'Care for every age, from pediatrics to senior health.'],
                ],
            ],
            'contact' => [
                'eyebrow' => 'Contact', 'heading' => "Let's find the right care for you.",
                'description' => 'Need help with appointments or hospital services? Reach out to our team and we will assist you.',
                'address' => 'GantGaw Street, Yangon, Myanmar (Burma)', 'phone' => '+959797978035',
                'email' => 'zenvora.hospital@gmail.com', 'hours' => 'Open during hospital hours',
            ],
        ];

        return $common[$slug] ?? [];
    }

    public function content(string $slug, bool $draft = false): array
    {
        $page = $this->pages->findBySlug($slug);
        $stored = $draft
            ? ($page?->draft_content ?? [])
            : ($page?->is_published ? ($page->published_content ?? []) : []);

        return array_replace($this->defaults($slug), $stored);
    }

    public function draft(string $slug): array
    {
        return $this->content($slug, true);
    }

    public function saveDraft(string $slug, array $content): WebsitePage
    {
        $page = $this->pages->findBySlug($slug) ?? new WebsitePage(['slug' => $slug]);
        $page->draft_content = Arr::only($content, array_keys($this->defaults($slug)));
        $page->save();

        return $page;
    }

    public function publish(string $slug): WebsitePage
    {
        return DB::transaction(function () use ($slug): WebsitePage {
            $page = $this->pages->findBySlug($slug) ?? new WebsitePage(['slug' => $slug]);
            $page->published_content = $page->draft_content ?? $this->defaults($slug);
            $page->is_published = true;
            $page->published_at = now();
            $page->save();

            return $page;
        });
    }

    public function unpublish(string $slug): WebsitePage
    {
        $page = $this->pages->findBySlug($slug) ?? new WebsitePage(['slug' => $slug]);
        $page->is_published = false;
        $page->save();

        return $page;
    }

    public function pageRecord(string $slug): ?WebsitePage
    {
        return $this->pages->findBySlug($slug);
    }
}
