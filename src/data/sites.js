import { donateLink } from './donation'

/**
 * The two websites. Each is built separately (npm run build:bic / build:sukoon)
 * and has its own navigation, footer, contact details and social accounts.
 *
 * Sister-site links default to the other site's sub-path (see urls in site.js);
 * set VITE_SISTER_URL when the sites live on separate domains.
 *
 * Any value set to `null` renders as a clearly identifiable "to be confirmed"
 * placeholder. Replace with official information only.
 */
const socialSlots = () => [
  { id: 'facebook', label: 'Facebook', href: null },
  { id: 'instagram', label: 'Instagram', href: null },
  { id: 'youtube', label: 'YouTube', href: null },
  { id: 'linkedin', label: 'LinkedIn', href: null },
  { id: 'x', label: 'X', href: null },
  { id: 'whatsapp', label: 'WhatsApp', href: null },
]

export const sites = {
  bic: {
    id: 'bic',
    name: 'Brisbane Islamic Centre',
    shortName: 'BIC',
    tagline: 'Faith — Knowledge — Community — Legacy',
    description:
      'Brisbane Islamic Centre — a Masjid Complex and the Queensland Muslim Cultural Heritage Centre, built on Faith, Knowledge, Community and Legacy.',
    defaultOgImage: null,
    // Light interface: frosted white surfaces so the official navy logo is shown as-is.
    navTone: 'light',
    footerTone: 'light',
    heroStyle: 'framed', // light hero: text + framed image (see bic.css)

    nav: [
      { label: 'Home', to: '/' },
      {
        label: 'About',
        children: [
          { label: 'About Us', to: '/about', text: 'Our story and purpose' },
          { label: 'Vision', to: '/vision', text: 'Faith, Knowledge, Community, Legacy' },
        ],
      },
      {
        label: 'Progress',
        children: [
          { label: 'Project Updates', to: '/project-updates', text: 'Milestones and current stage' },
        ],
      },
      { label: 'Sukoon Drive', to: '/sukoon-drive' },
      {
        label: 'Community',
        dynamic: 'events', // each event added in the admin panel is listed under Events (hooks/useNav.js)
        children: [
          { label: 'Events', to: '/events', text: 'Gatherings and open days' },
          { label: 'Honoured Guests', to: '/honoured-guests', text: 'Distinguished visitors' },
        ],
      },
      { label: 'Gallery', to: '/gallery' }, // each site shows only its own gallery
      { label: 'Contact', to: '/contact' },
    ],
    cta: { label: 'Donate', ...donateLink, icon: 'heart' },
    features: { donate: true, funding: true, events: true, guests: true },
    enquiryTopics: ['General enquiry', 'Masjid Complex', 'Cultural Heritage Centre', 'Donations & funding', 'Events', 'Media'],

    // Official details (from the BIC website, bic.org.au/contact-us)
    contact: {
      address: '161 Underwood Road, Eight Mile Plains, Brisbane, Queensland 4113, Australia',
      shortAddress: '161 Underwood Road, Eight Mile Plains QLD 4113', // footer
      postalAddress: 'Brisbane Islamic Centre, PO Box 250, Underwood, Brisbane, Queensland 4119, Australia',
      phone: '+61 468 825 786',
      email: 'info@bic.org.au',
      secretaryEmail: 'secretary@bic.org.au',
      hours: null,
      mapEmbedUrl: 'https://www.google.com/maps?q=161+Underwood+Road,+Eight+Mile+Plains+QLD+4113,+Australia&output=embed',
    },
    socials: socialSlots().map((s) => ({
      ...s,
      href: { facebook: 'https://www.facebook.com/groups/1038475222246006/', whatsapp: 'https://chat.whatsapp.com/BdkZWdhfariHbXxJIOwGY8' }[s.id] ?? s.href,
    })),
    legal: { name: null, registrationNumber: null, copyrightHolder: null, links: [{ label: 'Privacy Policy', href: '/privacy-policy' }] },

    sister: { id: 'sukoon', name: 'Sukoon Village', url: import.meta.env.VITE_SISTER_URL || null },
  },

  sukoon: {
    id: 'sukoon',
    name: 'Sukoon Village',
    shortName: 'Sukoon',
    tagline: 'A village for every stage of life',
    description:
      'Sukoon Village — Seniors Living, a Lifestyle Centre and a Childcare Centre: a village for every stage of life.',
    defaultOgImage: null,
    navTone: 'light',
    footerTone: 'dark',
    heroStyle: 'split',

    nav: [
      { label: 'Home', to: '/' },
      {
        label: 'The Village',
        children: [
          { label: 'Seniors Living', to: '/seniors-living', text: 'Dignity, comfort and connection' },
          { label: 'Lifestyle Centre', to: '/lifestyle-centre', text: 'The heart of village life' },
          { label: 'Childcare Centre', to: '/childcare-centre', text: 'Nurturing the next generation' },
        ],
      },
      { label: 'Sukoon Drive', to: '/sukoon-drive' },
      { label: 'Gallery', to: '/gallery' }, // each site shows only its own gallery
    ],
    // No donation page on Sukoon unless the organisation confirms one.
    // To enable: set features.donate = true and change cta to the donate route.
    // Menu button: Expressions of Interest, with the same link as the sticky
    // button below (set there). The Contact page is off on Sukoon for now.
    get cta() {
      const { label, href } = this.interest
      return href ? { label, href, target: '_blank', rel: 'noopener noreferrer' } : { label }
    },
    features: { donate: false, funding: false, events: false, guests: false },
    // Sticky "Expressions of Interest" button (bottom-right, every page).
    // href: null shows the button without a link until the form link is given.
    // logo: a picture shown above the button (file in src/assets/images/)
    // notice: shown first; the form opens only after the visitor agrees
    interest: {
      label: 'Expressions of Interest',
      href: 'https://form.jotform.com/232951557837468',
      logo: { image: 'logo-ray-white-rochedale', alt: 'Ray White Rochedale' },
      notice: {
        title: 'Privacy Notice',
        body: [
          'Expressions of Interest for Sukoon Village are managed directly by our appointed property agent, Ray White Rochedale.',
          'Information submitted through this form is provided directly to Ray White Rochedale for the purpose of responding to your enquiry and providing information about the proposed development.',
          {
            before: 'Please refer to ',
            link: { label: "Ray White Rochedale's Privacy Policy", href: 'https://www.raywhite.com/franchisee-privacy-policy/' },
            after: ' for information about how your personal information is collected, used and protected.',
          },
          'Submitting an Expression of Interest does not create any obligation to purchase.',
        ],
      },
    },
    enquiryTopics: ['General enquiry', 'Seniors Living', 'Lifestyle Centre', 'Childcare Centre', 'Media'],

    contact: { address: null, phone: null, email: null, hours: null, mapEmbedUrl: null },
    socials: socialSlots(),
    legal: { name: null, registrationNumber: null, copyrightHolder: null, links: [] },

    sister: { id: 'bic', name: 'Brisbane Islamic Centre', url: import.meta.env.VITE_SISTER_URL || null },
  },
}
