{{-- Styles communs des documents PDF (factures, avis d'opération, avis de virement). Compatible DomPDF : tableaux, pas de flexbox. --}}
<style>
  @page { margin: 132px 46px 86px; }
  body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.6px; color: #1F2A26; line-height: 1.5; margin: 0; }
  table { border-collapse: collapse; width: 100%; }
  td, th { vertical-align: top; }
  .muted { color: #6B746F; }
  .strong { font-weight: bold; }
  .mono { letter-spacing: .6px; }
  .r { text-align: right; }

  /* En-tête répété sur chaque page : bandeau vert, filet or */
  .hdr { position: fixed; top: -132px; left: -46px; right: -46px; height: 104px; background: #0E3B2E; }
  .hdr-rule { position: fixed; top: -28px; left: -46px; right: -46px; height: 4px; background: #C6A15B; }
  .hdr table { margin: 0 46px; width: auto; }
  .hdr td { vertical-align: middle; height: 104px; }
  .hdr .doc-title { font-size: 17px; font-weight: bold; color: #DCBE87; text-transform: uppercase; letter-spacing: 1.6px; text-align: right; }
  .hdr .doc-meta { font-size: 9px; color: #F5EDDD; text-align: right; margin-top: 5px; line-height: 1.6; }
  .hdr .brand-text { font-size: 20px; font-weight: bold; color: #FFFFFF; }

  /* Pied de page répété : mentions, coordonnées, pagination */
  .ftr { position: fixed; bottom: -64px; left: 0; right: 0; height: 52px; border-top: 2px solid #0E3B2E; padding-top: 7px; font-size: 7.8px; color: #6B746F; line-height: 1.5; }
  .ftr .pagenum:after { content: counter(page); }
  .ftr .site { color: #0E3B2E; font-weight: bold; }

  /* Titres de section : filet or à gauche */
  .sect { margin-top: 20px; }
  .sect-title { font-size: 8.4px; font-weight: bold; letter-spacing: 1.3px; text-transform: uppercase; color: #0E3B2E; border-left: 3px solid #C6A15B; padding-left: 7px; margin-bottom: 7px; }
  .lbl { font-size: 7.8px; letter-spacing: 1.1px; text-transform: uppercase; color: #8A928D; margin-bottom: 3px; }

  /* Bloc montant + tampon de statut */
  .hero { margin-top: 2px; }
  .hero td { vertical-align: middle; }
  .hero .amount { font-size: 26px; font-weight: bold; letter-spacing: -.3px; }
  .hero .kind { color: #4B5550; font-size: 10px; margin-top: 2px; }
  .tone-ok { color: #15803D; } .tone-bad { color: #B91C1C; } .tone-wait { color: #B45309; } .tone-neutral { color: #0E3B2E; }
  .stamp { display: inline-block; white-space: nowrap; border: 2.5px solid; padding: 6px 12px; font-size: 11px; font-weight: bold; letter-spacing: 1.4px; text-transform: uppercase; transform: rotate(-7deg); }
  .stamp.tone-ok { border-color: #15803D; } .stamp.tone-bad { border-color: #B91C1C; } .stamp.tone-wait { border-color: #B45309; } .stamp.tone-neutral { border-color: #0E3B2E; }

  /* Cartes émetteur / client */
  .parties { margin-top: 18px; }
  .parties td.card { width: 49%; background: #F6F3EC; padding: 11px 13px; }
  .parties td.gap { width: 2%; }
  .parties .name { font-weight: bold; font-size: 10.4px; color: #0E3B2E; }

  /* Lignes facturées */
  .items th { background: #0E3B2E; color: #FFFFFF; font-weight: bold; font-size: 8px; letter-spacing: 1px; text-transform: uppercase; padding: 7px 8px; text-align: left; }
  .items th.r { text-align: right; }
  .items td { padding: 8px; border-bottom: 1px solid #E4DFD3; }
  .items tr.alt td { background: #FAF8F3; }
  .totals { width: 46%; margin-left: 54%; margin-top: 6px; }
  .totals td { padding: 4px 8px; }
  .totals tr.grand td { background: #0E3B2E; color: #FFFFFF; font-weight: bold; font-size: 11px; padding: 8px; }
  .totals tr.grand td.r { color: #DCBE87; }

  /* Tableau clé / valeur */
  .kv td { padding: 6px 8px; border-bottom: 1px solid #E4DFD3; }
  .kv tr:nth-child(even) td { background: #FAF8F3; }
  .kv td.k { width: 40%; color: #6B746F; }
  .kv td.v { text-align: right; }

  /* Encadré récapitulatif (compte / règlement) */
  .box { border: 1px solid #C6A15B; background: #FFFCF5; padding: 4px 0; }
  .box .kv td { border-bottom: 1px solid #EFE6D2; background: transparent; }
  .box .kv tr:last-child td { border-bottom: 0; }

  .hint { margin-top: 6px; font-size: 8.6px; color: #6B746F; }
  .legal { margin-top: 22px; font-size: 8px; color: #8A928D; text-align: center; }
</style>
