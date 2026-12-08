#!/usr/bin/env bash
# Complète la chaîne de certificats du serveur FTP d'o2switch, qui n'envoie que son
# propre certificat. On suit les adresses « CA Issuers » (AIA) des certificats, en
# n'acceptant que :
#   - des adresses Let's Encrypt (http://<nom>.i.lencr.org/),
#   - des certificats qui ne sont pas auto-signés.
# Un certificat non auto-signé ne devient jamais une autorité de confiance à lui seul :
# Node doit toujours remonter jusqu'à une racine de son magasin. Un attaquant ne peut
# donc rien faire accepter qu'il n'aurait pas fait signer par une vraie racine.
#
# Usage : scripts/ftp-ca-chain.sh <hôte FTP> <fichier PEM de sortie>
set -euo pipefail
host="$1"
out="$2"
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT

openssl s_client -connect "$host:21" -starttls ftp </dev/null 2>/dev/null | openssl x509 -out "$work/cert.pem"
: >"$out"

for _ in 1 2 3; do
  url=$(openssl x509 -in "$work/cert.pem" -noout -ext authorityInfoAccess 2>/dev/null |
    sed -n 's/.*CA Issuers - URI:\(.*\)/\1/p' | head -1)
  [ -z "$url" ] && break
  if ! [[ "$url" =~ ^http://[a-z0-9-]+\.i\.lencr\.org/?$ ]]; then
    echo "Adresse d'émetteur inattendue, arrêt : $url" >&2
    exit 1
  fi
  curl -fsS --max-time 20 "$url" -o "$work/issuer.der"
  openssl x509 -inform der -in "$work/issuer.der" -out "$work/issuer.pem"
  subject=$(openssl x509 -in "$work/issuer.pem" -noout -subject -nameopt RFC2253)
  issuer=$(openssl x509 -in "$work/issuer.pem" -noout -issuer -nameopt RFC2253)
  if [ "${subject#subject=}" = "${issuer#issuer=}" ]; then
    echo "Certificat auto-signé ignoré : ${subject#subject=}" >&2
    break
  fi
  echo "Ajouté : ${subject#subject=} (émis par ${issuer#issuer=})"
  cat "$work/issuer.pem" >>"$out"
  cp "$work/issuer.pem" "$work/cert.pem"
done

test -s "$out"
