import { defineCollection } from 'astro:content';
import { glob, file } from 'astro/loaders';
import { z } from 'astro/zod';

const pionnieres = defineCollection({
  loader: glob({ pattern: '**/*.md', base: './src/content/pionnieres' }),
  schema: ({ image }) =>
    z.object({
      name: z.string(),
      years: z.string(),
      role: z.string(),
      intro: z.string(),
      bio: z.string(),
      description: z.string(),
      image: image(),
      /** Mois (1 à 12) où elle est « femme du mois ». */
      mois: z.number().int().min(1).max(12),
    }),
});

const ateliers = defineCollection({
  loader: file('./src/content/ateliers.json'),
  schema: z.object({
    title: z.string(),
    axe: z.enum(['Junior', 'Solidarité', 'Carrière', 'Lab']),
    line: z.string(),
  }),
});

/**
 * Agenda : prochains rendez-vous. Les dates passées sont masquées au build.
 * Exemple : { "id": "cyberdeck-1", "date": "2027-01-21", "heure": "14 h", "titre": "TP Cyberdeck",
 *             "lieu": "Lycée Arago, Perpignan", "axe": "Junior", "inscription": "https://…" }
 */
const agenda = defineCollection({
  loader: file('./src/content/agenda.json'),
  schema: z.object({
    date: z.coerce.date(),
    heure: z.string().optional(),
    titre: z.string(),
    lieu: z.string(),
    axe: z.enum(['Junior', 'Solidarité', 'Carrière', 'Lab']).optional(),
    inscription: z.url().optional(),
  }),
});

/**
 * Témoignages. Exemple : { "id": "lea", "citation": "…", "prenom": "Léa", "parcours": "Reconversion, 2025" }
 * La section n'apparaît que s'il y en a au moins un.
 */
const temoignages = defineCollection({
  loader: file('./src/content/temoignages.json'),
  schema: z.object({
    citation: z.string().max(280),
    prenom: z.string(),
    parcours: z.string(),
  }),
});

export const collections = { pionnieres, ateliers, agenda, temoignages };
