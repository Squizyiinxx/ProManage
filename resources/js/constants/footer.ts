import type { Component } from 'vue';

export interface FooterLink {
    name: string;
    url: string;
}

export interface FooterSection {
    title: string;
    links: FooterLink[];
}

export interface SocialMediaLink {
    name: string;
    url: string;
    icon: Component;
}

export const COMPANY_DETAILS = {
    name: 'ProManage',
    description:
        'Solusi cerdas untuk manajemen proyek yang efisien dan kolaborasi tim tanpa batas. Kami membantu Anda merencanakan, melacak, dan menyelesaikan setiap proyek dengan presisi.',
    copyright: 'Semua hak cipta dilindungi.',
};

// Add your official social links here when ready.
export const SOCIAL_MEDIA_LINKS: SocialMediaLink[] = [];

export const FOOTER_LINK_SECTIONS: FooterSection[] = [
    {
        title: 'Produk',
        links: [
            { name: 'Fitur Utama', url: '#features' },
            { name: 'Testimoni', url: '#testimonials' },
            { name: 'Harga', url: '#pricing' },
        ],
    },
    {
        title: 'Akses Aplikasi',
        links: [
            { name: 'Masuk', url: '/login' },
            { name: 'Daftar Akun', url: '/register' },
            { name: 'Dashboard', url: '/dashboard' },
        ],
    },
];
