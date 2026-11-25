<?php
/**
 * @file footer.php
 * @brief Pied de page HTML commun : ferme le main, affiche le footer et ferme body/html
 *
 * Inclus à la fin de chaque page. Affiche les auteures du site, le lien vers
 * le plan du site et le navigateur du visiteur (détecté via le User-Agent).
 *
 * @author Ines LAIFAOUI
 * @author Tianantenaina RAHARIMANANA
 * @author Meriem SIMYA
 * @version 1.0
 * @date 2026
 * @copyright L3 Informatique, CY Cergy Paris Université
 */
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $navigateur = 'Autre';
    if (str_contains($ua, 'Edg'))          $navigateur = 'Microsoft Edge';
    elseif (str_contains($ua, 'OPR'))      $navigateur = 'Opera';
    elseif (str_contains($ua, 'Chrome'))   $navigateur = 'Google Chrome';
    elseif (str_contains($ua, 'Firefox'))  $navigateur = 'Mozilla Firefox';
    elseif (str_contains($ua, 'Safari'))   $navigateur = 'Safari';
?>
</main>
<footer class="footer">
  <p class="footer-brand">Healoo</p>
  <p>&copy; 2026 &mdash; Ines LAIFAOUI, Tianantenaina RAHARIMANANA &amp; Meriem SIMYA &mdash; L3 Informatique, CY Cergy Paris Université</p>
  <p><a href="plan.php">Plan du site</a></p>
  <p class="footer-info">Votre navigateur&nbsp;: <?= e($navigateur) ?></p>
</footer>
<a href="#top" class="back-to-top" aria-label="Retour en haut de la page">&#8593;</a>
</body>
</html>
