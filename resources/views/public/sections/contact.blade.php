<!-- Contact Section -->
<section
    id="contact"
    class="relative scroll-mt-20 overflow-hidden bg-white px-5 py-20 sm:px-8 lg:px-12">

    <div class="mx-auto max-w-7xl">

        <!-- Heading -->
        <div class="mx-auto mb-14 max-w-2xl text-center">
            <span class="mb-4 inline-flex items-center rounded-full bg-[#117D73]/10 px-4 py-2 text-xs font-bold uppercase tracking-[0.2em] text-[#117D73]">
                Contact Us
            </span>

            <h2 class="text-3xl font-bold tracking-tight text-[#07345F] sm:text-4xl lg:text-5xl">
                We're Here to Help You
            </h2>

            <p class="mt-5 text-base leading-7 text-slate-600 sm:text-lg">
                Have a question or need assistance? Get in touch with
                our team. We are happy to help you with your healthcare needs.
            </p>
        </div>

        <div class="grid gap-10 lg:grid-cols-2 lg:gap-16">

            <!-- Contact Information -->
            <div>
                <div class="mb-8">
                    <h3 class="text-2xl font-bold text-[#07345F]">
                        Get in Touch
                    </h3>

                    <p class="mt-3 leading-7 text-slate-600">
                        Reach out to ZENVORA for general inquiries,
                        appointment information, or assistance with
                        our hospital services.
                    </p>
                </div>

                <div class="space-y-5">

                    <!-- Address -->
                    <div class="flex gap-5 rounded-2xl border border-[#E9EEF0] bg-[#F7FBFB] p-5">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[#117D73]/10 text-[#117D73]">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 21s7-5.2 7-12a7 7 0 10-14 0c0 6.8 7 12 7 12z"/>
                                <circle cx="12" cy="9" r="2.5" stroke-width="1.8"/>
                            </svg>
                        </div>

                        <div>
                            <h4 class="font-bold text-[#07345F]">Our Location</h4>
                            <p class="mt-1 text-sm leading-6 text-slate-600">
                                Add your hospital address here
                            </p>
                        </div>
                    </div>

                    <!-- Phone -->
                    <div class="flex gap-5 rounded-2xl border border-[#E9EEF0] bg-[#F7FBFB] p-5">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[#117D73]/10 text-[#117D73]">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 5a2 2 0 012-2h2.2a1 1 0 01.95.68l1.1 3.3a1 1 0 01-.5 1.2l-1.7.85a11 11 0 005.2 5.2l.85-1.7a1 1 0 011.2-.5l3.3 1.1a1 1 0 01.68.95V17a2 2 0 01-2 2h-1C8.1 19 3 13.9 3 7V5z"/>
                            </svg>
                        </div>

                        <div>
                            <h4 class="font-bold text-[#07345F]">Phone Number</h4>
                            <p class="mt-1 text-sm leading-6 text-slate-600">
                                Add your hospital phone number
                            </p>
                        </div>
                    </div>

                    <!-- Email -->
                    <div class="flex gap-5 rounded-2xl border border-[#E9EEF0] bg-[#F7FBFB] p-5">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[#117D73]/10 text-[#117D73]">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 6l9 7 9-7M5 5h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z"/>
                            </svg>
                        </div>

                        <div>
                            <h4 class="font-bold text-[#07345F]">Email Address</h4>
                            <p class="mt-1 text-sm leading-6 text-slate-600">
                                Add your hospital email address
                            </p>
                        </div>
                    </div>

                    <!-- Opening Hours -->
                    <div class="flex gap-5 rounded-2xl border border-[#E9EEF0] bg-[#F7FBFB] p-5">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[#117D73]/10 text-[#117D73]">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="9" stroke-width="1.8"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 7v5l3 2"/>
                            </svg>
                        </div>

                        <div>
                            <h4 class="font-bold text-[#07345F]">Opening Hours</h4>
                            <p class="mt-1 text-sm leading-6 text-slate-600">
                                Add your hospital's operating hours
                            </p>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Contact Form Presentation -->
            <div class="rounded-3xl border border-[#E9EEF0] bg-[#F7FBFB] p-7 shadow-sm sm:p-9">
                <h3 class="text-2xl font-bold text-[#07345F]">
                    Send Us a Message
                </h3>

                <p class="mt-2 text-sm leading-6 text-slate-600">
                    Fill in the details below and our team will be
                    happy to assist you.
                </p>

                <form action="#" method="POST" class="mt-8 space-y-5">
                    @csrf

                    <div>
                        <label for="contact_name" class="mb-2 block text-sm font-semibold text-slate-700">
                            Full Name
                        </label>

                        <input
                            id="contact_name"
                            type="text"
                            name="name"
                            placeholder="Enter your full name"
                            class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-[#117D73] focus:ring-4 focus:ring-[#117D73]/10">
                    </div>

                    <div>
                        <label for="contact_email" class="mb-2 block text-sm font-semibold text-slate-700">
                            Email Address
                        </label>

                        <input
                            id="contact_email"
                            type="email"
                            name="email"
                            placeholder="Enter your email address"
                            class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-[#117D73] focus:ring-4 focus:ring-[#117D73]/10">
                    </div>

                    <div>
                        <label for="contact_subject" class="mb-2 block text-sm font-semibold text-slate-700">
                            Subject
                        </label>

                        <input
                            id="contact_subject"
                            type="text"
                            name="subject"
                            placeholder="What is your message about?"
                            class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-[#117D73] focus:ring-4 focus:ring-[#117D73]/10">
                    </div>

                    <div>
                        <label for="contact_message" class="mb-2 block text-sm font-semibold text-slate-700">
                            Message
                        </label>

                        <textarea
                            id="contact_message"
                            name="message"
                            rows="5"
                            placeholder="Write your message here..."
                            class="w-full resize-none rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-[#117D73] focus:ring-4 focus:ring-[#117D73]/10"></textarea>
                    </div>

                    <button
                        type="button"
                        class="inline-flex w-full items-center justify-center rounded-xl bg-[#117D73] px-6 py-3.5 text-sm font-bold text-white transition hover:bg-[#0C6963]">
                        Send Message
                        <span class="ml-2" aria-hidden="true">→</span>
                    </button>

                    <p class="text-xs leading-5 text-slate-500">
                        Contact form submission will be connected to the
                        backend in a later development step.
                    </p>
                </form>
            </div>

        </div>
    </div>
</section>