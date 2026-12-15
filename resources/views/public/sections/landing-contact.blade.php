<section id="contact" class="max-w-[1400px] mx-auto px-5 md:px-10 pt-24 md:pt-32 pb-24">
    <div class="grid lg:grid-cols-[1fr_1.15fr] gap-12 lg:gap-16">
        <div class="reveal reveal-left">
            <p class="text-xs uppercase tracking-wide text-neutral-500 mb-3">Contact</p>
            <h2 class="text-3xl md:text-[40px] font-medium tracking-tight leading-[1.05]">Let's find the right<br />care for you.</h2>
            <p class="mt-5 max-w-[440px] text-[14px] text-neutral-600 leading-relaxed">Need help with appointments or hospital services? Reach out to our team and we will assist you.</p>
            <div class="mt-10 grid sm:grid-cols-2 gap-3">
                <div class="syn-chip flex items-start gap-3 border border-neutral-200 rounded-xl p-4 bg-white"><span class="w-9 h-9 shrink-0 rounded-full bg-neutral-100 grid place-items-center"><svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M12 21s-7-6-7-11a7 7 0 0 1 14 0c0 5-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg></span><div><div class="text-[11px] uppercase tracking-wide text-neutral-500">Address</div><div class="text-[13px] mt-0.5 leading-snug">Hospital address</div></div></div>
                <div class="syn-chip flex items-start gap-3 border border-neutral-200 rounded-xl p-4 bg-white"><span class="w-9 h-9 shrink-0 rounded-full bg-neutral-100 grid place-items-center"><svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/></svg></span><div><div class="text-[11px] uppercase tracking-wide text-neutral-500">Phone</div><div class="text-[13px] mt-0.5 leading-snug">Hospital phone</div></div></div>
                <div class="syn-chip flex items-start gap-3 border border-neutral-200 rounded-xl p-4 bg-white"><span class="w-9 h-9 shrink-0 rounded-full bg-neutral-100 grid place-items-center"><svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></span><div><div class="text-[11px] uppercase tracking-wide text-neutral-500">Email</div><div class="text-[13px] mt-0.5 leading-snug">Hospital email</div></div></div>
                <div class="syn-chip flex items-start gap-3 border border-neutral-200 rounded-xl p-4 bg-white"><span class="w-9 h-9 shrink-0 rounded-full bg-neutral-100 grid place-items-center"><svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span><div><div class="text-[11px] uppercase tracking-wide text-neutral-500">Hours</div><div class="text-[13px] mt-0.5 leading-snug">Open during hospital hours</div></div></div>
            </div>
            <div class="mt-3 h-[190px] rounded-2xl overflow-hidden bg-gradient-to-br from-[#e6dcd4] to-slate-300 grid place-items-center text-[12px] text-neutral-600">Hospital location</div>
        </div>

        <div class="reveal rounded-3xl border border-neutral-200 p-6 md:p-8 bg-white shadow-[0_30px_60px_-40px_rgba(0,0,0,.3)]" data-delay="2">
            <h3 class="text-xl font-medium tracking-tight">Request an appointment</h3>
            <p class="mt-2 text-[13px] text-neutral-600">Use the patient booking flow to request an appointment. You can book as a guest or sign in to your account.</p>
            <div class="mt-6">
                <a href="{{ \App\Support\AdminDashboardAccess::publicAppointmentBookingUrlFor(auth()->user()) }}" data-book class="btn-syn inline-flex justify-center bg-[#0e0e0e] text-white text-[11px] font-medium uppercase tracking-wide rounded-full px-8 py-4">Open booking form</a>
            </div>
        </div>
    </div>
</section>
