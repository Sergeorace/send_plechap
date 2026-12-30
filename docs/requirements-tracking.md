# Suivi des exigences — Pléchap

Référence : `Cahier_des_charges_Plechap (1).pdf` v1.1 (décembre 2026).

- **182 exigences fonctionnelles** : 77 Must, 80 Should, 25 Could.
- Statuts : `À analyser` · `En cours` · `Implémenté` · `Testé` · `Validé` · `Bloqué`.
- Une exigence n'est marquée `Implémenté` que lorsque le code existe ; `Testé` uniquement avec des tests verts ; `Validé` après recette.

| Référence | Module | Prio | Description | Statut | Fichiers / composants | Tests | Validation |
|---|---|---|---|---|---|---|---|
| RF-VIT-01 | VIT | M | Page d’accueil : bannière, catégories, produits à la une, nouvelles boutiques, livreurs disponibles, champ de suivi par code. | Testé | Vitrine/HomeController::home | tests/Feature/PublicCatalogTest.php | |
| RF-VIT-02 | VIT | M | Catalogue public paginé (défilement progressif) des articles de toutes les boutiques actives : photo, prix en FCFA, boutique, quartier. | Testé | Products/PublicProductController::index | tests/Feature/PublicCatalogTest.php | |
| RF-VIT-03 | VIT | M | Recherche par mot-clé et filtres (catégorie, fourchette de prix, boutique, quartier, disponibilité) ; tri par nouveauté, prix ou popularité. | Testé | Products/PublicProductController::index | tests/Feature/PublicCatalogTest.php | |
| RF-VIT-04 | VIT | M | Fiche article : galerie de photos, description, variantes, stock, boutique, avis, articles similaires, boutons « Ajouter au panier » et « Commander par WhatsApp ». | Testé | Products/PublicProductController::show + ProductResource | tests/Feature/PublicCatalogTest.php | |
| RF-VIT-05 | VIT | M | Annuaire des boutiques et fiche boutique (logo, bannière, horaires, adresse, note, badge, articles) avec une adresse propre du type /boutique/nom-de-la-boutique. | Testé | Shops/PublicShopController (index, show, alias /boutique/{slug}) | tests/Feature/PublicCatalogTest.php | |
| RF-VIT-06 | VIT | M | Livreurs disponibles : liste des livreurs en ligne (prénom, photo, véhicule, quartier de travail, note, nombre de courses), mise à jour en quasi temps réel. | Implémenté | Couriers/PublicCourierController::index (quasi temps réel via Reverb à venir) | | |
| RF-VIT-07 | VIT | M | Le téléphone et la position exacte d’un livreur ne sont jamais publics ; son affichage sur le site est soumis à son consentement. | Implémenté | PublicCourierController n’expose ni téléphone ni position ; filtré par `public_listing_consent` | | |
| RF-VIT-08 | VIT | M | Suivi par code : saisie du numéro de suivi puis accès à la page de suivi sans compte. | Testé | Tracking/TrackingController::track | tests/Feature/PublicCatalogTest.php | |
| RF-VIT-09 | VIT | M | Pages d’information : à propos, fonctionnement, grille des tarifs de livraison, FAQ, contact, conditions d’utilisation, confidentialité. | Implémenté | Vitrine/HomeController (info-pages, delivery-pricing) ; rendu frontend à brancher | | |
| RF-VIT-10 | VIT | M | Pages « Devenir commerçant » et « Devenir livreur » avec formulaire d’inscription. | À analyser | | | |
| RF-VIT-11 | VIT | S | Pages de partage légères générées par le serveur (balises Open Graph, données structurées produit, plan du site) : aperçu WhatsApp/Facebook et référencement naturel. | À analyser | | | |
| RF-VIT-12 | VIT | M | Performance web : images WebP redimensionnées, chargement différé, composants Flutter différés (deferred), mode économie de données. | À analyser | | | |
| RF-VIT-13 | VIT | C | Installation du site comme application web progressive (PWA). · Cahier des charges | À analyser | | | |
| RF-CPT-01 | CPT | M | Inscription et connexion par numéro de téléphone avec code OTP reçu par SMS ; e-mail facultatif. | Testé | backend/app/Modules/Authentication (OtpService, AuthController) | tests/Feature/AuthTest.php | |
| RF-CPT-02 | CPT | M | Rôles : client, commerçant, employé de boutique, livreur, gestionnaire de point relais, administrateur ; un même utilisateur peut être client et commerçant (bascule de rôle dans l’application). | Implémenté | Roles/Permissions + EnsureRole/EnsurePermission + seeders |  | |
| RF-CPT-03 | CPT | M | Commande en tant qu’invité : vérification du téléphone par OTP, compte créé et rattaché au numéro. | Testé | AuthController::verifyOtp | tests/Feature/AuthTest.php | |
| RF-CPT-04 | CPT | M | Dossier livreur : pièce d’identité, photo du visage, permis ou justificatif de moto, plaque, téléphone ; activation après validation par l’administrateur. | À analyser | | | |
| RF-CPT-05 | CPT | S | Dossier commerçant : identité et justificatif d’activité facultatif ; la boutique est publiée après validation. | À analyser | | | |
| RF-CPT-06 | CPT | S | Employés de boutique avec droits limités (publier des articles, préparer les commandes, sans accès aux finances). | À analyser | | | |
| RF-CPT-07 | CPT | M | Profil, liste des appareils connectés, déconnexion à distance, suppression du compte. | Testé | MeController (devices, consents, destroy) | tests/Feature/AuthTest.php | |
| RF-CPT-08 | CPT | M | Recueil et historique des consentements : géolocalisation, pièces d’identité, photos, affichage public du livreur. | Testé | consents + endpoints | tests/Feature/AuthTest.php | |
| RF-CPT-09 | CPT | M | Sessions sécurisées : jeton d’accès de courte durée, jeton de renouvellement rotatif, stockage chiffré sur l’appareil (Keychain / Keystore). | Testé | TokenService (access 15 min + refresh rotatif) | tests/Feature/AuthTest.php | |
| RF-CPT-10 | CPT | S | Code PIN et biométrie (empreinte, visage) pour déverrouiller l’application et valider les opérations sensibles (retrait d’argent, reversement). | En cours | MeController::setPin (PIN ; biométrie côté client) |  | |
| RF-CPT-11 | CPT | S | Changement de numéro de téléphone avec nouvelle vérification OTP ; récupération de compte. | Testé | MeController phone/change+confirm | tests/Feature/AuthTest.php | |
| RF-BOU-01 | BOU | M | Création de la boutique : nom, identifiant d’adresse unique, logo, bannière, description, catégorie, téléphone, WhatsApp, adresse de retrait avec position, horaires. | Testé | MerchantShopController::store (+ slug auto, rôle merchant) | tests/Feature/MerchantCatalogTest.php |  |
| RF-BOU-02 | BOU | M | États de la boutique : en attente, active, suspendue, fermée temporairement (mode vacances). | Implémenté | MerchantShopController::updateStatus (owner: active/temporarily_closed ; pending/suspended réservé admin — endpoint admin en phase ADM) | tests/Feature/MerchantCatalogTest.php |  |
| RF-BOU-03 | BOU | M | Tableau de bord : commandes du jour, chiffre d’affaires, articles en rupture, fonds en attente de reversement, avis récents. | Implémenté | MerchantShopController::dashboard (commandes du jour, CA, rupture, reversement, avis ; reversement alimenté phase Wallet) | tests/Feature/MerchantCatalogTest.php |  |
| RF-BOU-04 | BOU | S | Paramètres : moyens de paiement acceptés, frais de livraison payés par le commerçant, le client ou partagés, seuil de livraison offerte, politique de retour, zones desservies. | Testé | MerchantShopController::updateSettings | tests/Feature/MerchantCatalogTest.php |  |
| RF-BOU-05 | BOU | M | Partage : lien et QR code de la boutique et de chaque article, message WhatsApp préformaté (partage natif Flutter). | Implémenté | MerchantShopController::share (liens boutique/produits + texte WhatsApp ; QR côté client) | tests/Feature/MerchantCatalogTest.php |  |
| RF-BOU-06 | BOU | C | Personnalisation : thème de couleurs, message d’accueil, liens vers les réseaux sociaux. | Implémenté | champs theme/social_links/welcome_message dans Shop + update | tests/Feature/MerchantCatalogTest.php |  |
| RF-BOU-07 | BOU | C | Plusieurs boutiques pour un même commerçant. | Testé | POST /merchant/shops illimité par propriétaire | tests/Feature/MerchantCatalogTest.php |  |
| RF-BOU-08 | BOU | C | Statistiques : visites, articles les plus vus, taux de conversion. | En cours | compteurs visit_count/view_count/sold_count en place ; endpoint statistiques à ajouter | tests/Feature/PublicCatalogTest.php |  |
| RF-BOU-09 | BOU | S | Invitation de livreurs privés du commerçant par lien ou numéro de téléphone. · Cahier des charges | À analyser |  |  |  |
| RF-ART-01 | ART | M | Création d’un article : titre, description, catégorie, prix, photos (jusqu’à 8), taille du colis (petit, moyen, volumineux, fragile), état (neuf ou occasion). | Testé | MerchantProductController::store (photos ≤8, variantes, étiquettes, lot) | tests/Feature/MerchantCatalogTest.php |  |
| RF-ART-02 | ART | S | Variantes (taille, couleur, pointure) avec prix, stock et photo propres. | Implémenté | MerchantProductController store/update/destroyVariant + sync dans store/update | tests/Feature/MerchantCatalogTest.php |  |
| RF-ART-03 | ART | M | Stock par article ou variante : alerte de seuil bas, décrémentation à la confirmation, remise en stock à l’annulation, état « épuisé » à zéro. | Testé | MerchantProductController::updateStock (seuil d alerte, sold_out auto, stock_after) | tests/Feature/MerchantCatalogTest.php |  |
| RF-ART-04 | ART | M | États d’un article : brouillon, publié, masqué, épuisé, archivé. | Testé | statuts draft/published/hidden/archived/sold_out + transitions | tests/Feature/MerchantCatalogTest.php |  |
| RF-ART-05 | ART | M | Publication rapide depuis le mobile : photo prise à la caméra, compressée sur l’appareil avant envoi, brouillon conservé hors connexion. | Implémenté | upload photos compressé côté client + endpoint /photos ; brouillon hors-ligne = frontend | tests/Feature/MerchantCatalogTest.php |  |
| RF-ART-06 | ART | M | Catégories et sous-catégories gérées par l’administrateur ; étiquettes libres. | À analyser | catégories publiques en lecture (GET /categories) ; CRUD admin en phase ADM |  |  |
| RF-ART-07 | ART | S | Signalement d’un article, retrait par l’administrateur, liste des produits interdits. | À analyser |  |  |  |
| RF-ART-08 | ART | C | Prix promotionnel avec dates de début et de fin ; codes promo. | Implémenté | champs promo_price_xof/promo_starts_at/promo_ends_at sur produit ; table promo_codes sans CRUD marchand pour l instant |  |  |
| RF-ART-09 | ART | C | Duplication d’un article, modification en lot des prix et du stock, import Excel ou CSV. | Implémenté | MerchantProductController::duplicate + bulkUpdate ; import CSV/Excel à venir |  |  |
| RF-ART-10 | ART | S | Historique des mouvements de stock (entrées, ventes, corrections). | Testé | MerchantProductController::stockMovements | tests/Feature/MerchantCatalogTest.php |  |
| RF-CMD-01 | CMD | M | Panier persistant (compte ou invité) avec vérification du stock à chaque modification. | Testé | CartController (compte + X-Guest-Token, stock vérifié à chaque ajout/modif) | tests/Feature/OrdersFlowTest.php |  |
| RF-CMD-02 | CMD | M | Un panier contenant des articles de plusieurs boutiques est scindé en une commande par boutique, chacune avec sa livraison et ses frais. | Testé | CheckoutService::checkout — une commande par boutique, frais par boutique | tests/Feature/OrdersFlowTest.php |  |
| RF-CMD-03 | CMD | M | Tunnel de commande en quatre étapes : adresse, créneau, paiement, confirmation. | Testé | POST /orders/checkout (adresse, créneau, paiement, confirmation) | tests/Feature/OrdersFlowTest.php |  |
| RF-CMD-04 | CMD | M | Calcul instantané des frais de livraison selon la grille de zones avant validation. | Testé | DeliveryFeeService (zone par distance centre/rayon, tarif boutique > global, seuil livraison offerte) | tests/Feature/OrdersFlowTest.php |  |
| RF-CMD-05 | CMD | M | Trois options de paiement : mobile money payé d’avance, paiement à la livraison, déjà payé hors plateforme (commandes saisies à la main). | Implémenté | payment_method tmoney/flooz/card/cash_on_delivery ; payment_status pending — intégration agrégateur phase paiements | tests/Feature/OrdersFlowTest.php |  |
| RF-CMD-06 | CMD | M | Confirmation de la commande par le commerçant dans un délai fixé ; sans réponse, annulation automatique et remboursement. | Testé | MerchantOrderController::confirm (deadline 30 min, stock décrémenté à la confirmation) | tests/Feature/OrdersFlowTest.php | job auto-expires à prévoir (scheduler) |
| RF-CMD-07 | CMD | M | Modification ou annulation tant que le colis n’est pas récupéré, avec frais éventuels selon le statut. | Testé | OrderController::cancel + MerchantOrderController::reject/status (restock sur annulation post-confirmation) | tests/Feature/OrdersFlowTest.php | frais dannulation à définir |
| RF-CMD-08 | CMD | M | Commande manuelle par le commerçant pour une vente reçue sur WhatsApp : saisie rapide, création en série, duplication. | Testé | MerchantOrderController::storeManual (saisie rapide, confirmée direct, paid_offline) | tests/Feature/OrdersFlowTest.php | duplication série à ajouter si besoin |
| RF-CMD-09 | CMD | S | Bouton « Commander par WhatsApp » qui envoie à la boutique le récapitulatif du panier. | À analyser | texte WhatsApp de partage boutique dans MerchantShopController::share ; panier→WhatsApp à vérifier côté client |  |  |
| RF-CMD-10 | CMD | S | Historique des commandes, suivi de leur statut, rachat en un clic, reçu au format PDF. | Implémenté | GET /orders (historique), /orders/{id} (statuts), /receipt (reçu JSON ; PDF à générer), /reorder | tests/Feature/OrdersFlowTest.php | PDF reçu à générer |
| RF-CMD-11 | CMD | C | Favoris et liste d’envies ; application d’un code promo au panier. · Cahier des charges | Implémenté | promo_code appliqué au checkout (PromoCode validé dates/plafond) ; favoris non implémentés | tests/Feature/OrdersFlowTest.php | favoris à faire |
| RF-ADR-01 | ADR | M | Adresse en trois niveaux : ville et quartier (liste prédéfinie pour Lomé et environs), repère principal (« face à la pharmacie X »), précisions (couleur du portail, étage). | Testé | AddressController::store (ville/quartier prédéfinis, repère, détails) | tests/Feature/OrdersFlowTest.php |  |
| RF-ADR-02 | ADR | M | Pointage sur la carte avec repères de lieux connus (marchés, écoles, stations, églises). | Implémenté | GET /geo/landmarks (repères carte : marchés, écoles, stations, églises) + lat/lng | tests/Feature/OrdersFlowTest.php | fond de carte côté client |
| RF-ADR-03 | ADR | M | Position exacte par lien de localisation WhatsApp collé dans Pléchap, bouton « partager ma position » ou page web de confirmation d’adresse. | Implémenté | latitude/longitude + place_code sur Address ; import lien WhatsApp = parsing côté client | tests/Feature/OrdersFlowTest.php | parser le lien wa.me côté frontend |
| RF-ADR-04 | ADR | M | Détection d’adresse incomplète : confirmation de position exigée avant l’attribution. | Testé | Address::isComplete + confirmPosition + refus checkout si position non confirmée | tests/Feature/OrdersFlowTest.php |  |
| RF-ADR-05 | ADR | M | Zone et distance calculées automatiquement pour la tarification. | Testé | DeliveryFeeService::resolveZone (haversine centre/rayon) | tests/Feature/OrdersFlowTest.php |  |
| RF-ADR-06 | ADR | S | Code de lieu court et lisible (type Plus Code), réutilisable. | Implémenté | champ place_code (Plus Code) stocké sur addresses | tests/Feature/OrdersFlowTest.php | génération OLC côté client ou service |
| RF-ADR-07 | ADR | S | Carnet d’adresses du client (domicile, bureau, autre) : une position validée sert pour toutes les livraisons suivantes. | Testé | carnet /addresses CRUD + is_default | tests/Feature/OrdersFlowTest.php |  |
| RF-ADR-08 | ADR | S | Suggestions de repères à la saisie (autocomplétion locale, utilisable hors connexion pour les quartiers). | Implémenté | GET /geo/cities/{city}/neighborhoods + /geo/landmarks?q= (autocomplétion) | tests/Feature/OrdersFlowTest.php | cache offline côté client |
| RF-ADR-09 | ADR | C | Note vocale d’indications et photo de la façade, facultatives. | Implémenté | voice_note + facade_photo uploadés sur Address (facultatifs) | tests/Feature/OrdersFlowTest.php |  |
| RF-LIV-01 | LIV | M | Une livraison est créée automatiquement à la confirmation d’une commande ; elle peut aussi être créée à la main (livraison simple sans article de boutique). | Testé | DeliveryService::createForOrder (confirmation commande) + createSimple ; MerchantOrderController::createDeliveryFor | tests/Feature/DeliveriesFlowTest.php |  |
| RF-LIV-02 | LIV | M | Étiquette de colis imprimable ou affichable avec QR code, numéro de suivi, nom du client et zone. | Implémenté | MerchantDeliveryController::label (numéro, code court, URL, payload QR ; rendu étiquette côté client) | tests/Feature/DeliveriesFlowTest.php | impression/PDF étiquette à faire |
| RF-LIV-03 | LIV | S | Choix du créneau (matin, après-midi, soir, heure précise) et de l’urgence (standard, express). | Testé | champs delivery_slot (matin/après-midi/soir/exact) + delivery_method (standard/express) sur Delivery | tests/Feature/DeliveriesFlowTest.php |  |
| RF-LIV-04 | LIV | M | Trois modes d’attribution : manuelle (le commerçant choisit), livreurs privés du commerçant, automatique via le réseau partenaire. | Implémenté | assignment_mode auto/manual/private/partner + DeliveryService::assignManually | tests/Feature/DeliveriesFlowTest.php | private/partner = phases livreurs privés |
| RF-LIV-05 | LIV | S | Attribution automatique : la course est proposée aux livreurs disponibles les plus proches, classés par distance, note, taux d’acceptation et charge ; premier à accepter, délai de 60 secondes, puis livreur suivant et élargissement du rayon. | Testé | AttributionService : score distance/note/acceptation/charge, offre 60 s, vagues + rayon (deliveries:process-offers) | tests/Feature/DeliveriesFlowTest.php |  |
| RF-LIV-06 | LIV | S | Réattribution automatique si le livreur annule, ne se déplace pas ou devient injoignable. | Implémenté | processExpiredOffers + nouvelle vague ; aucun candidat → FAILED ; échec avant enlèvement ne clôture pas la commande | tests/Feature/DeliveriesFlowTest.php | timeout d immobilité à affiner |
| RF-LIV-07 | LIV | M | Disponibilité du livreur : en ligne, hors ligne, en pause ; zones de travail préférées. | Testé | CourierController::updateAvailability (online/offline/on_break) + zones préférées | tests/Feature/DeliveriesFlowTest.php |  |
| RF-LIV-08 | LIV | C | Regroupement de courses proches avec ordre de passage optimisé. | À analyser | | | |
| RF-LIV-09 | LIV | S | Carte en direct de tous les livreurs actifs d’un commerçant. · Cahier des charges | Implémenté | MerchantDeliveryController index/show + gpsPositions ; diffusion Reverb canal privé shop.{id} | tests/Feature/DeliveriesFlowTest.php | rendu carte frontend |
| RF-LVR-01 | LVR | M | Accueil avec bouton « en ligne » et liste des missions proposées (distance, gain, zone) ; offre sonore et vibrante avec compte à rebours. | Implémenté | GET /courier/offers + événement Reverb delivery.offer (compte à rebours) ; son/vibration côté app | tests/Feature/DeliveriesFlowTest.php |  |
| RF-LVR-02 | LVR | M | Détail de mission : adresses de retrait et de livraison, repères, note vocale, photo de façade, montant à encaisser, consignes. | Implémenté | missionPayload : adresses, repères, codes lieu, montant COD, consignes | tests/Feature/DeliveriesFlowTest.php | note vocale/photo façade à ajouter |
| RF-LVR-03 | LVR | M | Navigation intégrée ou ouverture de l’application de cartes préférée du livreur. | À analyser | Navigation intégrée : responsabilité de l app livreur Flutter |  |  |
| RF-LVR-04 | LVR | M | Boutons de changement de statut larges, utilisables d’une main (retrait, en route, arrivé, livré). | Testé | POST /courier/deliveries/{id}/status — transitions larges avec garde-fous serveur | tests/Feature/DeliveriesFlowTest.php |  |
| RF-LVR-05 | LVR | M | Localisation en arrière-plan avec notification permanente pendant une mission, sur Android (service de premier plan) comme sur iPhone. | Implémenté | POST /courier/location + événement courier.location ; service de premier plan = frontend | tests/Feature/DeliveriesFlowTest.php |  |
| RF-LVR-06 | LVR | M | Mode économie : fréquence GPS adaptative, cartes allégées, compression des données, alerte de batterie faible. | Implémenté | champ data_saver_mode sur Courier ; adaptation côté client | tests/Feature/DeliveriesFlowTest.php |  |
| RF-LVR-07 | LVR | S | Fonctionnement hors connexion : actions enregistrées localement puis synchronisées au retour du réseau. | À analyser | Mode hors connexion : file d attente locale côté app Flutter |  |  |
| RF-LVR-08 | LVR | S | Portefeuille : gains du jour, de la semaine et du mois, commissions, primes, historique ; demande de retrait vers le mobile money. | À analyser | Portefeuille livreur : phase paiements/Wallet |  |  |
| RF-LVR-09 | LVR | S | Caisse : espèces détenues et montant à reverser au commerçant ou à Pléchap. | À analyser | Caisse livreur : phase paiements/Wallet |  |  |
| RF-LVR-10 | LVR | S | Signalement d’incident avec photo (client absent, adresse introuvable, colis endommagé, refus, accident). | Testé | POST /courier/incidents (types + photos + géoloc) | tests/Feature/DeliveriesFlowTest.php |  |
| RF-LVR-11 | LVR | C | Bouton SOS (alerte et position envoyées à l’administrateur et à un contact d’urgence) et partage de trajet avec un proche. | Implémenté | Incident::TYPE_SOS + endpoint incidents ; diffusion admin phase ADM | tests/Feature/DeliveriesFlowTest.php | contact d urgence à configurer |
| RF-LVR-12 | LVR | S | Parcours d’accueil : tutoriel court et vérification guidée des autorisations (localisation, notifications, économie de batterie). | À analyser | Parcours d accueil livreur : frontend Flutter |  |  |
| RF-SUI-01 | SUI | M | Carte avec position du livreur, point de départ, destination et tracé du trajet. | Implémenté | GET /track/{code} : position livreur, adresses, statut ; rendu carte frontend | tests/Feature/DeliveriesFlowTest.php |  |
| RF-SUI-02 | SUI | M | Mise à jour de la position toutes les 5 à 10 secondes (adaptative), sans rechargement de l’écran. | Implémenté | POST /courier/location (5-10 s côté client) + push Reverb courier.location canal track.{n} | tests/Feature/DeliveriesFlowTest.php |  |
| RF-SUI-03 | SUI | M | Heure estimée d’arrivée (ETA) et distance restante recalculées en continu. | En cours | GET /track/{code} expose position/fraîcheur ; ETA + distance restante à calculer | tests/Feature/DeliveriesFlowTest.php | ETA à implémenter |
| RF-SUI-04 | SUI | M | Chronologie des statuts avec date et heure de chaque étape. | Testé | timeline statusHistories (statut, horodatage, note) | tests/Feature/DeliveriesFlowTest.php |  |
| RF-SUI-05 | SUI | M | Indication claire quand la position est ancienne (« dernière position il y a 2 minutes »). | Testé | position.age_seconds + position.fresh (<30 s) dans /track/{code} | tests/Feature/DeliveriesFlowTest.php |  |
| RF-SUI-06 | SUI | M | Page de suivi ultra-légère (moins de 150 Ko) servie par le serveur, avec version texte seule (statut, ETA) si la carte ne charge pas. | Implémenté | GET /track/{code} JSON léger ; page HTML allégée + mode texte = frontend | tests/Feature/DeliveriesFlowTest.php | page web à créer |
| RF-SUI-07 | SUI | M | Identité du livreur : prénom, photo, type de moto, plaque, note moyenne. | Testé | identité livreur publique : prénom, véhicule, plaque, note (jamais téléphone/GPS exact) | tests/Feature/DeliveriesFlowTest.php |  |
| RF-SUI-08 | SUI | S | Suivi par SMS pour les clients sans smartphone : un message à chaque étape avec un lien court. | À analyser | SMS de suivi : phase COM (SmsSender existe) |  |  |
| RF-SUI-09 | SUI | S | Carte du commerçant avec tous les colis en cours et leur état. · Cahier des charges | Implémenté | MerchantDeliveryController::index (file + active_only) + push canal shop.{id} | tests/Feature/DeliveriesFlowTest.php | rendu carte frontend |
| RF-PAI-01 | PAI | S | Paiement mobile money (T-Money de Togocom, Flooz de Moov Africa) via un agrégateur de paiement ou les API des opérateurs ; confirmation par rappel automatique (webhook). | À analyser | | | |
| RF-PAI-02 | PAI | S | Séquestre : l’argent payé d’avance est bloqué par Pléchap et libéré au commerçant après la remise confirmée ou après un délai de contestation. | À analyser | | | |
| RF-PAI-03 | PAI | S | Frais de livraison payables par le commerçant, par le client ou partagés. | À analyser | | | |
| RF-PAI-04 | PAI | S | Paiement à la livraison : le livreur indique le montant et le moyen encaissés ; un écart avec le montant attendu déclenche une alerte. | À analyser | | | |
| RF-PAI-05 | PAI | S | Caisse du livreur : solde des espèces et plafond autorisé, au-delà duquel le reversement est obligatoire avant toute nouvelle course. | À analyser | | | |
| RF-PAI-06 | PAI | S | Reversement des espèces par dépôt mobile money vers Pléchap ou le commerçant, avec preuve de transaction. | À analyser | | | |
| RF-PAI-07 | PAI | S | Reversement des fonds aux commerçants selon la périodicité choisie (instantané, quotidien, hebdomadaire), après déduction de la commission. | À analyser | | | |
| RF-PAI-08 | PAI | S | Remboursement du client en cas d’échec imputable au commerçant ou au livreur. | À analyser | | | |
| RF-PAI-09 | PAI | S | Relevé financier téléchargeable (PDF et CSV) et rapprochement quotidien des encaissements. | À analyser | | | |
| RF-PAI-10 | PAI | S | Journal comptable inaltérable de toutes les opérations (qui, quoi, quand, combien) ; traitement idempotent des webhooks. | À analyser | | | |
| RF-PAI-11 | PAI | C | Acompte exigé pour les clients à risque ; avoir de remboursement utilisable sur une prochaine commande. · Cahier des charges | À analyser | | | |
| RF-ABO-01 | ABO | S | Offres d’abonnement mensuelles distinctes pour les commerçants (Découverte, Essentiel, Pro) et pour les livreurs (Standard, Pass, Pro) ; prix, avantages et commission de chaque offre paramétrables par l’administrateur. | À analyser | | | |
| RF-ABO-02 | ABO | S | Offre gratuite permanente pour les commerçants et accès sans abonnement pour les livreurs, avec une commission plus élevée. | À analyser | | | |
| RF-ABO-03 | ABO | S | Essai gratuit de 30 jours à la première inscription. | À analyser | | | |
| RF-ABO-04 | ABO | S | Souscription et renouvellement par mobile money (T-Money, Flooz) depuis l’application, avec rappels avant l’échéance (5 jours et 1 jour). | À analyser | | | |
| RF-ABO-05 | ABO | S | Abonnement sans engagement : changement d’offre ou résiliation à tout moment ; une hausse de niveau est immédiate, une baisse ou une résiliation prend effet à la fin de la période payée. | À analyser | | | |
| RF-ABO-06 | ABO | S | Délai de grâce de 7 jours après une échéance impayée, puis retour à l’offre gratuite (commerçant) ou suspension des nouvelles offres de course (livreur) ; aucune donnée n’est supprimée. | À analyser | | | |
| RF-ABO-07 | ABO | S | Un livreur dont l’abonnement est impayé termine ses missions en cours et peut retirer ses gains. | À analyser | | | |
| RF-ABO-08 | ABO | S | Application automatique de la commission liée à l’offre à la clôture de chaque commande ou livraison. | À analyser | | | |
| RF-ABO-09 | ABO | S | Limites par offre (nombre d’articles, d’employés, de boutiques, statistiques) contrôlées côté serveur ; au-delà du plafond, les articles excédentaires sont masqués, jamais supprimés. | À analyser | | | |
| RF-ABO-10 | ABO | S | Factures et reçus d’abonnement au format PDF, historique des paiements. | À analyser | | | |
| RF-ABO-11 | ABO | C | Simulateur d’économie dans l’application : coût mensuel estimé selon l’offre, d’après l’activité réelle de l’utilisateur. | À analyser | | | |
| RF-ABO-12 | ABO | S | Tableau de bord administrateur : abonnés par offre, revenu mensuel récurrent, résiliations, impayés. | À analyser | | | |
| RF-ABO-13 | ABO | C | Prélèvement de l’abonnement sur le solde de la boutique ou sur les gains du livreur, avec accord explicite. | À analyser | | | |
| RF-ABO-14 | ABO | C | Codes de lancement (mois offert, parrainage) pour le pilote. · Cahier des charges | À analyser | | | |
| RF-CNF-01 | CNF | M | Code de remise à 4 chiffres envoyé au client et saisi par le livreur ; sans téléphone, validation par appel de confirmation ou signature à l’écran. | À analyser | | | |
| RF-CNF-02 | CNF | S | Photo au retrait (état du colis) et à la remise (colis remis ou porte du client). | À analyser | | | |
| RF-CNF-03 | CNF | S | Géofence de remise : validation acceptée seulement à moins de 150 mètres de l’adresse, sauf dérogation justifiée. | À analyser | | | |
| RF-CNF-04 | CNF | S | Vérification des boutiques et badge « boutique vérifiée » après contrôle par l’administrateur. | À analyser | | | |
| RF-CNF-05 | CNF | S | Score de fiabilité du livreur (ponctualité, taux de réussite, notes, litiges). | À analyser | | | |
| RF-CNF-06 | CNF | S | Liste noire administrative (clients frauduleux, livreurs suspendus) avec motif et possibilité de recours. | À analyser | | | |
| RF-CNF-07 | CNF | C | Score de fiabilité du client visible du commerçant ; acompte exigé au-delà d’un seuil d’échecs. | À analyser | | | |
| RF-CNF-08 | CNF | C | Détection de position suspecte (positions incohérentes, vitesses impossibles, fausse position) avec alerte et suspension de la mission. | À analyser | | | |
| RF-CNF-09 | CNF | C | Vérification régulière du livreur par selfie. | À analyser | | | |
| RF-COM-01 | COM | M | Notifications multicanal : push (Firebase), SMS, WhatsApp (option du commerçant), avec bascule automatique vers le SMS si la notification ne peut être livrée. | À analyser | | | |
| RF-COM-02 | COM | M | Messages types pour chaque étape, personnalisables avec le nom de la boutique. | À analyser | | | |
| RF-COM-03 | COM | M | Alertes au commerçant : nouvelle commande, stock bas, livraison effectuée, paiement reçu. | À analyser | | | |
| RF-COM-04 | COM | S | Alerte de proximité envoyée au client (« le livreur est à 5 minutes »). | À analyser | | | |
| RF-COM-05 | COM | S | Préférences de notification paramétrables par utilisateur ; canaux Android et catégories iOS distincts. | À analyser | | | |
| RF-COM-06 | COM | C | Appel masqué : client et livreur s’appellent sans voir leurs numéros réels. | À analyser | | | |
| RF-COM-07 | COM | C | Chat court avec messages rapides (« Je suis devant », « Pouvez-vous partager votre position ? »). | À analyser | | | |
| RF-COM-08 | COM | S | Interface en français, messages simples et pictogrammes ; extension possible à l’éwé et au kabiyè. | À analyser | | | |
| RF-COM-09 | COM | S | Centre de notifications dans l’application (historique, lu / non lu). · Cahier des charges | À analyser | | | |
| RF-INC-01 | INC | S | Motifs d’échec normalisés : client injoignable, adresse introuvable, client absent, refus du colis, colis endommagé, paiement refusé, incident de sécurité. | À analyser | | | |
| RF-INC-02 | INC | S | Procédure d’échec : tentative d’appel, attente rémunérée limitée à 10 minutes, constat avec photo, clôture en échec. | À analyser | | | |
| RF-INC-03 | INC | S | Reprogrammation en un clic par le client ou le commerçant ; nouvelle tentative facturée selon la grille. | À analyser | | | |
| RF-INC-04 | INC | S | Retour au commerçant avec preuve de remise ; remise du stock à jour. | À analyser | | | |
| RF-INC-05 | INC | S | Retour ou échange demandé par le client : livraison retour liée à la commande d’origine. | À analyser | | | |
| RF-INC-06 | INC | S | Ouverture d’un litige par le client, le commerçant ou le livreur avec description, photos et historique automatique ; arbitrage par l’administrateur (remboursement, indemnisation, sanction). | À analyser | | | |
| RF-INC-07 | INC | S | Suivi des litiges avec délais de traitement et notification des décisions. | À analyser | | | |
| RF-INC-08 | INC | C | Livraison à un tiers autorisé (voisin, gardien) ou dépôt en point relais. | À analyser | | | |
| RF-EVA-01 | EVA | S | Note de 1 à 5 étoiles et commentaire sur la livraison (ponctualité, état du colis, courtoisie). | À analyser | | | |
| RF-EVA-02 | EVA | S | Avis sur l’article et sur la boutique, réservé aux clients ayant reçu la commande (achat vérifié). | À analyser | | | |
| RF-EVA-03 | EVA | S | Moyenne glissante et badges (« livreur 5 étoiles », « boutique fiable »). | À analyser | | | |
| RF-EVA-04 | EVA | S | Examen par l’administrateur des avis abusifs ou signalés. | À analyser | | | |
| RF-EVA-05 | EVA | C | Le livreur note le client et le commerçant ; le commerçant répond aux avis. | À analyser | | | |
| RF-RAP-01 | RAP | M | Commerçant : commandes par statut, chiffre d’affaires, ventes par article, fonds en attente, taux de réussite, délai moyen, zones actives, performance par livreur. | À analyser | | | |
| RF-RAP-02 | RAP | S | Livreur : courses et gains du jour, taux d’acceptation, note, objectifs et primes. | À analyser | | | |
| RF-RAP-03 | RAP | S | Administrateur : commandes, livraisons, volume financier, commissions, litiges ouverts, boutiques et livreurs actifs, carte de chaleur des demandes. | À analyser | | | |
| RF-RAP-04 | RAP | C | Alertes de pilotage : retard anormal, écart de caisse, livreur inactif avec colis, pic de demandes sans livreur. | À analyser | | | |
| RF-RAP-05 | RAP | S | Exports PDF, Excel et CSV avec filtres de période. · Cahier des charges | À analyser | | | |
| RF-ADM-01 | ADM | M | Gestion des utilisateurs, validation des boutiques et des dossiers livreurs, suspension et réactivation. | À analyser | | | |
| RF-ADM-02 | ADM | M | Gestion des catégories de produits, de la liste des produits interdits et de la modération des articles. | À analyser | | | |
| RF-ADM-03 | ADM | M | Paramétrage des zones, tarifs, commissions, primes, plafonds de caisse et offres d’abonnement. | À analyser | | | |
| RF-ADM-04 | ADM | M | Gestion du contenu du site vitrine : bannières, produits à la une, pages d’information. | À analyser | | | |
| RF-ADM-05 | ADM | S | Gestion des litiges, remboursements et sanctions. | À analyser | | | |
| RF-ADM-06 | ADM | S | Modèles de messages et paramètres de notification. | À analyser | | | |
| RF-ADM-07 | ADM | S | Journal d’audit de toutes les actions sensibles (qui a modifié quoi et quand). | À analyser | | | |
| RF-ADM-08 | ADM | C | Gestion des points relais : création, capacité, horaires, commissions. | À analyser | | | |
| RF-ADM-09 | ADM | M | Contrôle des versions : version minimale d’application exigée, mode maintenance, interrupteurs de fonctionnalités. | À analyser | | | |
| RF-SUP-01 | SUP | S | Centre d’aide intégré : questions fréquentes par profil (client, commerçant, livreur). | À analyser | | | |
| RF-SUP-02 | SUP | S | Création d’un ticket de support avec description et pièces jointes ; suivi de son état. | À analyser | | | |
| RF-SUP-03 | SUP | S | Contact rapide du support par appel ou WhatsApp depuis l’application. | À analyser | | | |
| RF-SUP-04 | SUP | S | File de tickets côté administration : affectation, réponse, clôture, délais. | À analyser | | | |
| RF-SUP-05 | SUP | S | Signalement d’abus (boutique, article, utilisateur) depuis chaque écran concerné. | À analyser | | | |
| RF-SUP-06 | SUP | C | Tutoriels courts (images ou vidéos légères) pour les commerçants et les livreurs. · Cahier des charges | À analyser | | | |
| RF-MOB-01 | MOB | M | Base de code Dart partagée pour Android, iPhone et web, organisée en paquets réutilisables (monorepo). | À analyser | | | |
| RF-MOB-02 | MOB | M | Fonctionnement hors connexion : base locale, file d’attente d’actions persistée, synchronisation avec reprise automatique. | En cours | file d attente + sync : frontend ; base idempotency_keys côté serveur pour rejouer sans doublon | tests/Feature/MobileConfigTest.php | côté app Flutter |
| RF-MOB-03 | MOB | M | Mode économie de données : images à qualité réduite, animations et cartes allégées, préférence mémorisée. | À analyser | | | |
| RF-MOB-04 | MOB | M | Contrôle de version au démarrage : invite de mise à jour, mise à jour obligatoire si la version est trop ancienne. | Testé | GET /app/config (min/latest/force_update par plateforme) + middleware version_compare | tests/Feature/MobileConfigTest.php | invite/update imposée côté app |
| RF-MOB-05 | MOB | M | Liens profonds (App Links Android, Universal Links iOS) : un lien de boutique, d’article ou de suivi ouvre l’application si elle est installée, sinon le site. | À analyser | | | |
| RF-MOB-06 | MOB | M | Gestion guidée des permissions (localisation, caméra, notifications) avec écran d’explication avant la demande système. | À analyser | | | |
| RF-MOB-07 | MOB | M | Capture et compression des images sur l’appareil, sans bloquer l’interface (isolate). | À analyser | | | |
| RF-MOB-08 | MOB | M | Internationalisation par fichiers ARB : français par défaut, structure prête pour l’éwé et le kabiyè. | À analyser | | | |
| RF-MOB-09 | MOB | M | Rapports de plantage et mesure d’audience respectueuse de la vie privée (avec consentement). | À analyser | | | |
| RF-MOB-10 | MOB | M | Compatibilité : Android 6.0 (API 23) et plus, iOS 13 et plus, navigateurs récents. | À analyser | | | |
| RF-MOB-11 | MOB | S | Accessibilité : thème clair et sombre, texte agrandi, contrastes AA, libellés pour lecteur d’écran (TalkBack, VoiceOver). | À analyser | | | |
| RF-MOB-12 | MOB | S | Démarrage rapide : écran de lancement natif, chargement différé des modules lourds (cartes, graphiques). | À analyser | | | |
| RF-MOB-13 | MOB | C | Configuration à distance (Remote Config) pour activer ou désactiver une fonctionnalité sans republier. | Testé | GET /app/config?platform&version&lang → feature flags ciblés (rules platform/version/lang) | tests/Feature/MobileConfigTest.php | console admin des flags phase ADM |
