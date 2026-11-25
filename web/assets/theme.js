/**
 * @file theme.js
 * @brief Mode clair / mode sombre du site Healoo
 *
 * Applique le thème enregistré dans le navigateur (localStorage) dès le
 * chargement de la page, puis branche le bouton #theme-toggle du header.
 * Sans choix enregistré, le site s'affiche en mode clair.
 *
 * @author Ines LAIFAOUI
 * @author Tianantenaina RAHARIMANANA
 * @author Meriem SIMYA
 * @version 1.0
 * @date 2026
 */
(function () {
    var DEFAUT = 'light';
    var CLE = 'healoo-theme';

    function lire() {
        try { return localStorage.getItem(CLE); } catch (e) { return null; }
    }
    function ecrire(valeur) {
        try { localStorage.setItem(CLE, valeur); } catch (e) { /* stockage indisponible */ }
    }

    var theme = lire();
    if (theme !== 'dark' && theme !== 'light') { theme = DEFAUT; }
    document.documentElement.setAttribute('data-theme', theme);

    document.addEventListener('DOMContentLoaded', function () {
        var bouton = document.getElementById('theme-toggle');
        if (!bouton) { return; }

        function afficher() {
            var sombre = document.documentElement.getAttribute('data-theme') === 'dark';
            bouton.setAttribute('aria-pressed', sombre ? 'true' : 'false');
            bouton.textContent = sombre ? '☀ Mode clair' : '☾ Mode sombre';
        }

        bouton.addEventListener('click', function () {
            var suivant = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', suivant);
            ecrire(suivant);
            afficher();
        });
        afficher();
    });
})();
