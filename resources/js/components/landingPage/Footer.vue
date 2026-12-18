<script setup lang="ts">
import { COMPANY_DETAILS, FOOTER_LINK_SECTIONS, SOCIAL_MEDIA_LINKS } from '@/constants/footer';
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage<SharedData>();
const supportEmail = computed(() => page.props.supportEmail || null);
const canResetPassword = computed(() => Boolean(page.props.canResetPassword));
</script>

<template>
    <footer id="contact" class="footer">
        <div class="footer-container">
            <div class="footer-section">
                <div class="footer-logo">
                    <img src="/assets/logoPro.png" :alt="COMPANY_DETAILS.name" class="logo-img object-contain" />
                    <h3 class="text-lg font-bold">{{ COMPANY_DETAILS.name }}</h3>
                </div>
                <p class="footer-description">{{ COMPANY_DETAILS.description }}</p>
                <div v-if="SOCIAL_MEDIA_LINKS.length > 0" class="social-links">
                    <a
                        v-for="social in SOCIAL_MEDIA_LINKS"
                        :key="social.name"
                        :href="social.url"
                        target="_blank"
                        rel="noopener noreferrer"
                        :aria-label="social.name"
                        class="social-icon"
                    >
                        <component :is="social.icon" class="h-4 w-4" />
                    </a>
                </div>
            </div>

            <div class="footer-links-container">
                <div v-for="(section, index) in FOOTER_LINK_SECTIONS" :key="index" class="footer-section">
                    <h4 class="footer-heading">{{ section.title }}</h4>
                    <ul class="footer-links">
                        <li v-for="link in section.links" :key="link.name">
                            <a :href="link.url">{{ link.name }}</a>
                        </li>
                    </ul>
                </div>

                <div class="footer-section">
                    <h4 class="footer-heading">Dukungan</h4>
                    <ul class="footer-links">
                        <li v-if="supportEmail">
                            <a :href="`mailto:${supportEmail}`">Hubungi Kami</a>
                        </li>
                        <li>
                            <a href="#pricing">Informasi Paket</a>
                        </li>
                        <li v-if="canResetPassword">
                            <a href="/forgot-password">Lupa Kata Sandi</a>
                        </li>
                        <li v-else class="text-sm leading-relaxed text-neutral-400">
                            Lupa kata sandi? Hubungi administrator tim Anda.
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <p class="copyright">&copy; {{ new Date().getFullYear() }} {{ COMPANY_DETAILS.name }}. {{ COMPANY_DETAILS.copyright }}</p>
            <p class="copyright">
                <a v-if="supportEmail" :href="`mailto:${supportEmail}`" class="transition hover:text-white">{{ supportEmail }}</a>
                <span v-else>Bantuan dikelola oleh administrator workspace.</span>
            </p>
        </div>
    </footer>
</template>
