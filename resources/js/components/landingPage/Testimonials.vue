<script setup lang="ts">
import TestimonialCard from './TestimonialCard.vue';

const isTestimonialVisible = true;
</script>

<template>
    <section id="testimonials" class="py-16 md:py-24">
        <div class="container mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mx-auto mb-16 max-w-3xl text-center">
                <h2 class="mb-4 text-3xl font-bold">Apa Kata Klien Kami</h2>
                <p class="text-muted-foreground text-lg">Tim dan perusahaan meningkatkan produktivitas mereka bersama ProManage</p>
            </div>

            <div class="grid grid-cols-1 gap-8 md:grid-cols-3">
                <TestimonialCard
                    name="Sarah Johnson"
                    title="CTO, TechVision Corp"
                    :stars="5"
                    :isTestimonialVisible="isTestimonialVisible"
                    message="ProManage telah mengubah cara tim kami mengelola proyek. Dengan fitur impor/ekspor Excel dan pelacakan tenggat waktu, efisiensi kami meningkat lebih dari 40%."
                    :delay="0"
                />

                <TestimonialCard
                    name="Andi Wijaya"
                    title="Project Manager, InoCorp"
                    :stars="5"
                    :isTestimonialVisible="isTestimonialVisible"
                    message="Sistem role & permission management ProManage sangat fleksibel untuk struktur tim kami yang kompleks. Tracking histori perubahan membuat akuntabilitas tim meningkat drastis."
                    :delay="200"
                />

                <TestimonialCard
                    name="Dian Pratiwi"
                    title="Operations Lead, CreativeHub"
                    :stars="4"
                    :isTestimonialVisible="isTestimonialVisible"
                    message="Dengan dashboard ringkas dan manajemen lampiran PDF di setiap proyek maupun tugas, koordinasi antar divisi jadi jauh lebih cepat dan terdokumentasi rapi."
                    :delay="400"
                />
            </div>
        </div>
    </section>
</template>
