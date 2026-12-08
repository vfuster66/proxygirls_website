export const SITE = {
  name: "ProxyGirl's",
  slogan: 'Le numérique accessible à toutes',
  description:
    "ProxyGirl's, association des Pyrénées-Orientales née à 42 Perpignan : ateliers, mentorat et réseau pour que chaque femme trouve sa place dans le numérique.",
  email: 'contact@proxygirls.fr',
  helloasso: 'https://www.helloasso.com/associations/proxygirl-s',
  espaceBureau: 'https://espace.proxygirls.fr',
  eviedev: 'https://eviedev.fr/',
  socials: [
    { label: 'LinkedIn', href: 'https://www.linkedin.com/company/proxygirl-s' },
    { label: 'Instagram', href: 'https://www.instagram.com/proxygirls66' },
    { label: 'Facebook', href: 'https://www.facebook.com/profile.php?id=61551244190491' },
  ],
} as const;

/** Navigation principale (en-tête et pied de page). */
export const NAV = [
  { href: '/', label: 'Accueil' },
  { href: '/ateliers/', label: 'Ateliers' },
  { href: '/nos-actions/', label: 'Nos actions' },
  { href: '/pionnieres/', label: 'Pionnières' },
  { href: '/association/', label: "L'association" },
  { href: '/contact/', label: 'Contact' },
] as const;

export const AXES = [
  {
    id: 'junior',
    num: '01',
    name: 'Junior',
    public: 'Collèges et lycées',
    pitch: 'Donner envie aux filles de choisir le numérique, avant que les stéréotypes ne choisissent pour elles.',
    tags: ['Orientation', 'Code', 'Jeux vidéo', 'IA', 'Cybersécurité'],
    when: '1er semestre',
    action: 'TP Cyberdeck',
  },
  {
    id: 'solidarite',
    num: '02',
    name: 'Solidarité',
    public: 'Associations, centres sociaux',
    pitch: 'Rendre chacune autonome en ligne, en sécurité, et fière de l’être.',
    tags: ['Démarches en ligne', 'Sécurité', 'Confiance en soi'],
    when: '1er semestre',
    action: 'Cycle pilote avec la Maison Entre Parenthèses',
  },
  {
    id: 'carriere',
    num: '03',
    name: 'Carrière',
    public: 'Étudiantes et adultes',
    pitch: 'Accompagner les reconversions, comme les nôtres, jusqu’au premier emploi.',
    tags: ['Reconversion', 'Insertion', 'Mentorat'],
    when: 'Printemps',
    action: 'Rencontres avec 42 Perpignan et les missions locales',
  },
  {
    id: 'lab',
    num: '04',
    name: 'Lab',
    public: 'Tous publics',
    pitch: 'Apprendre en construisant, ensemble : de l’assistant IA au jeu vidéo.',
    tags: ['Projets collaboratifs', 'Intelligence artificielle', 'Objets connectés'],
    when: '2nd semestre',
    action: 'Lancement du premier projet',
  },
] as const;

export const ROADMAP = [
  { when: '1er semestre', title: 'TP Cyberdeck', text: 'Junior · premiers ateliers dans les collèges et lycées.' },
  { when: '1er semestre', title: 'Cycle pilote', text: 'Solidarité · avec la Maison Entre Parenthèses.' },
  { when: 'Printemps', title: 'Rencontres', text: 'Carrière · avec 42 Perpignan et les missions locales.' },
  { when: '2nd semestre', title: 'Lancement du Lab', text: 'Lab · un premier projet collaboratif, ouvert à toutes.' },
] as const;
