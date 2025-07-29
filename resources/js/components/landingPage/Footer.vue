<script setup lang="ts">
import { ref } from 'vue';
import {
  COMPANY_DETAILS,
  SOCIAL_MEDIA_LINKS,
  FOOTER_LINK_SECTIONS,
  SUPPORTED_LANGUAGES,
} from '@/constants/footer';

const props = defineProps({
  defaultLanguage: {
    type: String,
    default: 'id',
  },
});

const emit = defineEmits(['language-change']);

const selectedLanguage = ref(props.defaultLanguage);

const changeLanguage = (event: Event) => {
  const target = event.target as HTMLSelectElement;
  emit('language-change', target.value);
};
</script>

<template>
  <footer class="footer">
    <div class="footer-container">
      <div class="footer-section">
        <div class="footer-logo">
          <img src="/assets/logoPro.png" :alt="COMPANY_DETAILS.name" class="logo-img" />
          <h3>{{ COMPANY_DETAILS.name }}</h3>
        </div>
        <p class="footer-description">{{ COMPANY_DETAILS.description }}</p>
        <div class="social-links">
          <a v-for="social in SOCIAL_MEDIA_LINKS" :key="social.name" :href="social.url" :aria-label="social.name" class="social-icon">
            <component :is="social.icon" />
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
      </div>
    </div>

    <div class="footer-bottom">
      <p class="copyright">&copy; {{ new Date().getFullYear() }} {{ COMPANY_DETAILS.name }}. {{ COMPANY_DETAILS.copyright }}</p>
      <div class="language-selector" v-if="SUPPORTED_LANGUAGES.length > 0">
        <select v-model="selectedLanguage" @change="changeLanguage">
          <option v-for="lang in SUPPORTED_LANGUAGES" :key="lang.code" :value="lang.code">{{ lang.name }}</option>
        </select>
      </div>
    </div>
  </footer>
</template>
