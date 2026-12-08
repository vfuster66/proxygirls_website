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

export const collections = { pionnieres, ateliers };
