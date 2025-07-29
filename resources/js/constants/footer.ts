import { Facebook, Instagram, Linkedin, Twitter } from "lucide-vue-next";

export const COMPANY_DETAILS = {
    name: 'ProManage',
    description: 'Solusi cerdas untuk manajemen proyek yang efisien dan kolaborasi tim tanpa batas. Kami membantu Anda merencanakan, melacak, dan menyelesaikan setiap proyek dengan presisi, memastikan ide-ide Anda terealisasi menjadi kesuksesan nyata.',
    copyright: 'Semua hak cipta dilindungi.',
};

export const SOCIAL_MEDIA_LINKS = [
    { name: 'Facebook', url: 'https://facebook.com/promanageapp', icon: Facebook }, 
    { name: 'Instagram', url: 'https://instagram.com/promanage_official', icon: Instagram },
    { name: 'Twitter', url: 'https://twitter.com/promanage', icon: Twitter },
    { name: 'LinkedIn', url: 'https://linkedin.com/company/promanage-solutions', icon: Linkedin },
];

export const FOOTER_LINK_SECTIONS = [
    {
        title: 'Produk',
        links: [
            { name: 'Fitur Utama', url: '/features' },
            { name: 'Harga', url: '/pricing' },
            { name: 'Integrasi', url: '/integrations' },
            { name: 'Demo', url: '/demo' },
        ],
    },
    {
        title: 'Perusahaan',
        links: [
            { name: 'Tentang Kami', url: '/about' },
            { name: 'Karir', url: '/careers' },
            { name: 'Blog', url: '/blog' },
            { name: 'Kontak', url: '/contact' },
        ],
    },
    {
        title: 'Sumber Daya',
        links: [
            { name: 'Bantuan', url: '/help' },
            { name: 'Dokumentasi', url: '/docs' },
            { name: 'Tutorial', url: '/tutorials' },
            { name: 'Kebijakan Privasi', url: '/privacy-policy' },
        ],
    },
];

export const SUPPORTED_LANGUAGES = [
    { code: 'id', name: 'Bahasa Indonesia' },
    { code: 'en', name: 'English' },
];

