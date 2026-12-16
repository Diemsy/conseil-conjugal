#!/usr/bin/env python3
"""
Copie statique du site pour la démo GitHub Pages.

Usage : lancer le site en local (npm start), puis
    python3 outils/export-statique.py [URL du site local] [dossier de sortie] [chemin public]
Par défaut : http://127.0.0.1:9400  ->  _site  ->  /conseil-conjugal/

La copie :
- télécharge chaque page et les fichiers qu'elle utilise (CSS, JS, polices, images) ;
- réécrit les adresses pour le chemin public de GitHub Pages ;
- interdit l'indexation (noindex) : c'est une démo, le vrai site ne doit pas être concurrencé ;
- désactive l'envoi du formulaire et de la réservation en visio, sans serveur derrière ;
  les créneaux affichés sont ceux du jour de l'export : relancer l'export régulièrement.
"""
import os
import re
import sys
import urllib.parse
import urllib.request

LOCAL = (sys.argv[1] if len(sys.argv) > 1 else 'http://127.0.0.1:9400').rstrip('/')
SORTIE = sys.argv[2] if len(sys.argv) > 2 else '_site'
PUBLIC = sys.argv[3] if len(sys.argv) > 3 else '/conseil-conjugal/'

PAGES = ['/', '/pourquoi-consulter/', '/les-seances/', '/qui-suis-je/', '/prendre-rendez-vous/', '/mentions-legales/']
# Visiteur anonyme : évite la connexion automatique de Playground.
ENTETES = {'Cookie': 'playground_auto_login_already_happened=1', 'User-Agent': 'export-statique'}

DEMO_FORMULAIRE = """
<script>
/* Démo statique : le formulaire n'envoie rien. */
(function () {
	var f = document.getElementById('formulaire');
	if (!f) { return; }
	f.addEventListener('submit', function (e) {
		e.preventDefault();
		setTimeout(function () {
			if (f.querySelector('[aria-invalid="true"]')) { return; }
			var b = f.querySelector('button[type=submit]');
			if (b) { b.disabled = false; b.textContent = 'Envoyer ma demande'; }
			var n = f.querySelector('.cc-notice') || document.createElement('p');
			n.className = 'cc-notice'; n.setAttribute('role', 'status');
			n.textContent = 'Version de démonstration : le formulaire n’envoie pas de message. Sur le site définitif, la demande sera transmise par e-mail.';
			f.insertBefore(n, f.firstChild); n.scrollIntoView({ block: 'center' });
		}, 0);
	});
})();
</script>
"""

BANDEAU = ('<div style="background:#2e2622;color:#fbf4ec;font:14px/1.4 system-ui,sans-serif;'
           'padding:8px 16px;text-align:center">Version de démonstration du futur site</div>')


def lire(chemin):
    req = urllib.request.Request(LOCAL + chemin, headers=ENTETES)
    with urllib.request.urlopen(req) as r:
        return r.read()


def fichier_sortie(chemin):
    chemin = urllib.parse.urlparse(chemin).path
    if chemin.endswith('/'):
        chemin += 'index.html'
    return os.path.join(SORTIE, chemin.lstrip('/'))


def ecrire(chemin, contenu):
    dest = fichier_sortie(chemin)
    os.makedirs(os.path.dirname(dest), exist_ok=True)
    with open(dest, 'wb') as f:
        f.write(contenu)


def references(texte, base):
    """Adresses locales utilisées par une page ou une feuille de style."""
    trouve = set()
    motifs = [r'(?:src|href)=["\']([^"\']+)["\']', r'url\(["\']?([^)"\']+)["\']?\)', r'"(https?:\\?/\\?/[^"]+?\.(?:js|css|woff2|png|jpg|svg)[^"]*)"']
    for m in motifs:
        for u in re.findall(m, texte):
            u = u.replace('\\/', '/')
            if u.startswith('data:') or u.startswith('#') or u.startswith('mailto:') or u.startswith('tel:'):
                continue
            absolue = urllib.parse.urljoin(base, u)
            if absolue.startswith(LOCAL) and '/wp-admin' not in absolue and '/wp-json' not in absolue and 'xmlrpc' not in absolue:
                p = urllib.parse.urlparse(absolue)
                if re.search(r'\.(css|js|woff2?|png|jpe?g|svg|webp|gif|ico)$', p.path):
                    trouve.add(p.path)
    return trouve


def reecrire(texte):
    texte = texte.replace(LOCAL + '/', PUBLIC).replace(LOCAL.replace('/', '\\/') + '\\/', PUBLIC.replace('/', '\\/'))
    texte = texte.replace(LOCAL, PUBLIC.rstrip('/'))
    # Le numéro de version (?ver=…) ne sert à rien sur des fichiers statiques.
    return texte


def main():
    fichiers, faits = set(), set()
    for page in PAGES:
        html = lire(page).decode('utf-8')
        fichiers |= references(html, LOCAL + page)
        # Liens techniques de WordPress sans objet dans une copie statique (API, oEmbed, flux, RSD).
        html = re.sub(r"<link[^>]+(?:wp-json|oembed|xmlrpc|/feed/|dns-prefetch|EditURI|shortlink)[^>]*>\n?", '', html)
        html = reecrire(html)
        html = re.sub(r"<meta name=['\"]robots['\"][^>]*>", '', html)
        html = html.replace('<head>', '<head>\n<meta name="robots" content="noindex, nofollow">', 1)
        html = re.sub(r'(<body[^>]*>)', r'\1' + BANDEAU, html, count=1)
        if 'cc-rdv-data' in html:
            # Réservation en visio : démonstration, rien n'est enregistré.
            html = html.replace('<head>', '<head>\n<script>window.ccDemo = true;</script>', 1)
        if 'id="formulaire"' in html:
            html = re.sub(r'action="[^"]*admin-post\.php"', 'action="#formulaire"', html)
            html = html.replace('</body>', DEMO_FORMULAIRE + '</body>')
        ecrire(page, html.encode('utf-8'))
        print('page', page)

    while fichiers - faits:
        chemin = (fichiers - faits).pop()
        faits.add(chemin)
        try:
            contenu = lire(chemin)
        except Exception as e:  # noqa: BLE001
            print('  ignoré', chemin, e)
            continue
        if chemin.endswith(('.css', '.js')):
            texte = contenu.decode('utf-8', 'replace')
            fichiers |= references(texte, LOCAL + chemin)
            contenu = reecrire(texte).encode('utf-8')
        ecrire(chemin, contenu)
    print(len(faits), 'fichiers')

    # Page 404 et désactivation de Jekyll (dossiers commençant par « _ »).
    with open(os.path.join(SORTIE, '.nojekyll'), 'w') as f:
        f.write('')
    with open(os.path.join(SORTIE, 'robots.txt'), 'w') as f:
        f.write('User-agent: *\nDisallow: /\n')


if __name__ == '__main__':
    main()
