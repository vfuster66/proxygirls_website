#!/usr/bin/env node
/**
 * Déploie dist/ sur l'hébergement o2switch en FTPS (FTP chiffré par TLS).
 *
 * Pourquoi FTPS plutôt que SSH : chez o2switch, SSH n'accepte que des IP
 * autorisées une à une dans cPanel, alors que les machines GitHub Actions
 * changent d'adresse à chaque exécution.
 *
 * Variables d'environnement (fichier .env en local, secrets GitHub en CI) :
 *   FTP_HOST      — ex. ftp.proxygirls.fr ou le nom du serveur o2switch
 *   FTP_USER      — compte FTP créé dans cPanel
 *   FTP_PASSWORD  — mot de passe de ce compte
 *   FTP_REMOTE    — dossier du site (défaut : public_html)
 *   FTP_SECURE    — 1 = FTPS explicite (défaut), 0 = FTP en clair (déconseillé)
 *   FTP_TLS_NAME  — nom attendu dans le certificat TLS du serveur, s'il diffère de FTP_HOST
 *                   (o2switch présente le certificat du serveur mutualisé, ex. arancia.o2switch.net)
 *   FTP_VERBOSE   — 1 pour afficher les échanges FTP
 */
import { existsSync, readFileSync } from 'node:fs';
import { access } from 'node:fs/promises';
import { resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { Client } from 'basic-ftp';

const root = resolve(fileURLToPath(new URL('..', import.meta.url)));

function loadEnvFile(path) {
  if (!existsSync(path)) return;
  for (const line of readFileSync(path, 'utf8').split('\n')) {
    const trimmed = line.trim();
    if (!trimmed || trimmed.startsWith('#')) continue;
    const eq = trimmed.indexOf('=');
    if (eq === -1) continue;
    const key = trimmed.slice(0, eq).trim();
    let value = trimmed.slice(eq + 1).trim();
    if ((value.startsWith('"') && value.endsWith('"')) || (value.startsWith("'") && value.endsWith("'"))) {
      value = value.slice(1, -1);
    }
    if (process.env[key] === undefined) process.env[key] = value;
  }
}

loadEnvFile(resolve(root, '.env'));
const localDir = resolve(root, 'dist');
const { FTP_HOST: host, FTP_USER: user, FTP_PASSWORD: password } = process.env;
const remoteDir = process.env.FTP_REMOTE || 'public_html';
const secure = (process.env.FTP_SECURE ?? '1') !== '0';
const tlsName = process.env.FTP_TLS_NAME || host;

if (!host || !user || !password) {
  console.error('Variables requises : FTP_HOST, FTP_USER, FTP_PASSWORD (optionnel : FTP_REMOTE, FTP_SECURE).');
  process.exit(1);
}

try {
  await access(localDir);
} catch {
  console.error(`Build introuvable : ${localDir}\nLance d'abord : npm run build`);
  process.exit(1);
}

const client = new Client(120_000);
client.ftp.verbose = process.env.FTP_VERBOSE === '1';

try {
  console.log(`Connexion ${secure ? 'FTPS' : 'FTP'} → ${host}…`);
  await client.access({ host, user, password, secure, secureOptions: { servername: tlsName } });
  await client.ensureDir(remoteDir);
  console.log(`Envoi de dist/ → ${remoteDir}…`);
  await client.uploadFromDir(localDir);
  console.log('Déploiement terminé.');
} catch (err) {
  console.error('Échec du déploiement :', err);
  process.exitCode = 1;
} finally {
  client.close();
}
