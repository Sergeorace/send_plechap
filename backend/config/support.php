<?php

return [
    'contact' => [
        'phone' => env('SUPPORT_PHONE', '+228 90 00 00 00'),
        'whatsapp' => env('SUPPORT_WHATSAPP', '+228 90 00 00 00'),
        'email' => env('SUPPORT_EMAIL', 'support@plechap.tg'),
        'hours' => '7h-22h',
    ],

    'faq' => [
        'all' => [
            ['q' => 'Comment passer une commande ?', 'a' => 'Parcourez le catalogue, ajoutez des articles au panier puis validez la commande avec votre adresse de livraison.'],
            ['q' => 'Quels moyens de paiement sont acceptés ?', 'a' => 'Paiement mobile money, espèces à la livraison et portefeuille Pléchap.'],
            ['q' => 'Comment suivre ma livraison ?', 'a' => 'Ouvrez le détail de votre commande : le suivi en temps réel s’affiche dès qu’un livreur est assigné.'],
        ],
        'client' => [
            ['q' => 'Puis-je annuler ma commande ?', 'a' => 'Oui, tant que la boutique ne l’a pas confirmée. Après confirmation, contactez le support.'],
            ['q' => 'Que faire si mon colis est endommagé ?', 'a' => 'Prenez des photos et ouvrez un litige depuis le détail de la commande.'],
        ],
        'merchant' => [
            ['q' => 'Comment gérer mon stock ?', 'a' => 'Dans Espace commerçant > Articles, ajustez les quantités ou activez les alertes de stock bas.'],
            ['q' => 'Quand suis-je payé ?', 'a' => 'Les fonds sont libérés après livraison confirmée, vers votre portefeuille Pléchap.'],
        ],
        'courier' => [
            ['q' => 'Comment accepter une course ?', 'a' => 'Activez le statut « en ligne » puis acceptez l’offre dans les délais affichés.'],
            ['q' => 'Quand suis-je payé ?', 'a' => 'Vos gains sont crédités sur votre caisse livreur après chaque livraison encaissée.'],
        ],
    ],
];
