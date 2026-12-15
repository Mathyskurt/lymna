/* Assistant Lymna.fr — widget de chat partagé par toutes les pages (v2)
   - Mode IA : /chat.php (API Claude) dès qu'une clé est configurée dans chat-config.php
   - Mode hors ligne : base de connaissances locale avec détection d'intention par mots-clés */
(function(){
  var fab=document.getElementById('cb-fab'),panel=document.getElementById('cb-panel'),log=document.getElementById('cb-log'),form=document.getElementById('cb-bar'),inp=document.getElementById('cb-in'),send=document.getElementById('cb-send');
  if(!fab||!panel)return;
  try{var st=document.createElement('style');st.textContent='#cb-log .cb-b a{color:#00F2FE;text-decoration:underline;text-underline-offset:2px;word-break:break-word}#cb-log .cb-b a:hover{color:#fff}';document.head.appendChild(st);}catch(e){}
  var hist=[],busy=false,ctaShown=false,started=false,nUser=0,live=null,lastIntent=null;

  /* ---------- base de connaissances (mode hors ligne) ---------- */
  function norm(s){return (s||'').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g,'').replace(/[’']/g,' ');}
  var K=[
    {id:'salut',r:[/\b(bonjour|salut|hello|bonsoir|coucou|hey)\b/],
     a:"Bonjour ! Je suis l’assistant de Lymna.fr. Je peux vous parler de nos services (sites web, automatisations, applications), de nos tarifs, des logiciels du Store ou vous aider à prendre rendez-vous. Que puis-je faire pour vous ?",
     s:['Quels sont vos services ?','Combien coûte un site ?','Voir le Store']},
    {id:'services',r:[/\bservices?\b/,/\bprestations?\b/,/\bque (faites|proposez)/,/\b(vous faites|vous proposez) quoi\b/,/\bvotre (offre|activite|metier)\b/,/\bvos offres\b/],
     a:"Lymna.fr accompagne les TPE, PME et indépendants sur 6 pôles :\n• **Sites web** modernes créés avec l’IA (dès 299 €) — /sites/\n• **Automatisation** administrative et commerciale : factures, relances, tri d’e-mails (dès 499 €) — /automatisations/\n• **Applications métier** privées sur mesure (dès 699 €) — /applications/\n• **Applications divertissement** : jeux, quiz (dès 99 €) — /divertissement/\n• **Marketing & communication** : textes, visuels, réseaux sociaux (dès 129 €) — /marketing/\n• **Maintenance** à partir de 29 €/mois — /maintenance/\nEt des logiciels prêts à l’emploi dans le Store : /store/\nQuel est votre projet ?",
     s:['Combien coûte un site ?','Automatiser mes factures','Voir le Store']},
    {id:'qui',r:[/\bqui (etes|est|se cache)/,/\bloic\b/,/\ba propos\b/,/\bvotre entreprise\b/,/\bc est quoi lymna\b/,/\blymna c est\b/,/\bpresentez/],
     a:"Lymna.fr, c’est Loïc MICHEL, entrepreneur individuel installé à Thénac, en Dordogne, près de Bergerac. Il conçoit des sites web, des automatisations et des applications pour les petites entreprises, en s’appuyant sur l’IA pour aller plus vite et coûter moins cher. Vous avez un interlocuteur unique, du devis à la maintenance.",
     s:['Quels sont vos services ?','Où intervenez-vous ?','Prendre rendez-vous']},
    {id:'site',r:[/\bsites?\b/,/\bvitrine\b/,/\bsite web\b/,/\brefonte\b/,/\binternet\b/,/\bwordpress\b/,/\blanding\b/,/\be-?commerce\b/,/\bboutique en ligne\b/],
     a:"Nous créons des sites vitrines modernes, rapides et adaptés au mobile, conçus avec l’aide de l’IA : restaurant, artisan, commerce, profession libérale… Prix à partir de 299 € (TVA non applicable), montant exact sur devis gratuit après un échange sur votre besoin. Le nom de domaine et l’hébergement restent à votre nom. Détails : /sites/\nVous partez de zéro ou vous avez déjà un site à refaire ?",
     s:['Combien de temps ça prend ?','Et la maintenance ?','Voir une réalisation']},
    {id:'seo',r:[/\breferenc/,/\bseo\b/,/\bgoogle\b/,/\bvisibilite\b/,/\bpremiere page\b/,/\bfiche google\b/],
     a:"Chaque site est livré avec de bonnes bases pour Google : pages rapides, adaptées au mobile, balises et textes travaillés, plan du site, et aide pour votre fiche Google Business. Nous ne promettons pas de position garantie (personne ne peut honnêtement le faire), mais nous mettons toutes les chances de votre côté.",
     s:['Combien coûte un site ?','Marketing et réseaux sociaux']},
    {id:'auto',r:[/\bautomati/,/\bfactur/,/\brelances?\b/,/\badministratif/,/\bpaperasse\b/,/\btri.*mails?\b/,/\bcrm\b/,/\bdevis automatique/,/\bgagner du temps\b/,/\btaches? repetitives?\b/],
     a:"Nous automatisons les tâches répétitives qui vous prennent du temps : création et envoi de factures, relances clients, tri des e-mails, comptes rendus, suivi des prospects… À partir de 499 € (TVA non applicable), sur devis. Détails : /automatisations/\nQuelle tâche vous fait perdre le plus de temps aujourd’hui ?",
     s:['Combien ça coûte ?','Prendre rendez-vous']},
    {id:'appli',r:[/\bapplications?\b/,/\bappli\b/,/\bapp\b/,/\bsur[- ]mesure\b/,/\blogiciel (metier|interne)\b/,/\boutil interne\b/],
     a:"Nous développons des applications métier privées, sur mesure : planning, gestion de stock, suivi de chantier, prise de commande, tableau de bord… Elles fonctionnent sur ordinateur, tablette et téléphone, à partir de 699 € (TVA non applicable), sur devis. Détails : /applications/\nNous avons aussi des logiciels prêts à l’emploi dans le Store : /store/",
     s:['Voir le Store','Prendre rendez-vous']},
    {id:'jeux',r:[/\bjeux?\b/,/\bdivertissement\b/,/\bludique\b/,/\bquiz\b/,/\banimation\b/],
     a:"Côté divertissement, nous créons des jeux et applications ludiques (quiz, jeux de soirée, animations pour événements) à partir de 99 € : /divertissement/\nVous pouvez déjà essayer gratuitement le Quiz Famille TV et le cahier « Cap sur la 6e ! » dans le Store : /store/famille/",
     s:['Voir le Store','Combien ça coûte ?']},
    {id:'marketing',r:[/\bmarketing\b/,/\bcommunication\b/,/\breseaux? sociaux\b/,/\bfacebook\b/,/\binstagram\b/,/\bnewsletter\b/,/\blogo\b/,/\bvisuels?\b/,/\bflyers?\b/,/\bidentite visuelle\b/],
     a:"Pour le marketing et la communication : rédaction de textes, visuels, publications pour les réseaux sociaux, newsletters, logo et identité visuelle, le tout cohérent avec votre site. À partir de 129 € (TVA non applicable). Détails : /marketing/",
     s:['Combien coûte un site ?','Prendre rendez-vous']},
    {id:'maintenance',r:[/\bmaintenance\b/,/\bmises? a jour\b/,/\bsauvegardes?\b/,/\bsupport\b/,/\bsecurite\b/,/\bapres la livraison\b/,/\babonnement\b/],
     a:"Trois formules de maintenance (TVA non applicable) :\n• **Essentiel 29 €/mois** : mises à jour, sécurité, sauvegardes hebdomadaires, support par e-mail\n• **Confort 69 €/mois** : + 1 h d’interventions incluse chaque mois, bilan trimestriel\n• **Sérénité 149 €/mois** : + 3 h incluses, sauvegardes quotidiennes, visio de suivi mensuelle\nEngagement de 12 mois puis mensuel. Détails : /maintenance/",
     s:['Combien coûte un site ?','Prendre rendez-vous']},
    {id:'prix',r:[/\bprix\b/,/\btarifs?\b/,/\bcout/,/\bcombien\b/,/\bdevis\b/,/\bbudget\b/,/\bcher\b/,/\beuros?\b/],
     a:"Nos prix de création sont « à partir de » (TVA non applicable) : site web 299 €, marketing 129 €, application divertissement 99 €, automatisation 499 €, application métier 699 €. Le montant exact dépend de votre projet et figure dans un devis gratuit, valable 30 jours. Maintenance : 29, 69 ou 149 €/mois. Tout est détaillé ici : /tarifs/",
     s:['Comment se passe le paiement ?','Demander un devis'],cta:true},
    {id:'delai',r:[/\bdelais?\b/,/\bcombien de temps\b/,/\bduree\b/,/\brapidement\b/,/\bquand (pouvez|serait|sera)/,/\burgent/],
     a:"Le délai dépend de la taille du projet : il est fixé noir sur blanc dans le devis, après un premier échange. Grâce à l’IA, nous allons généralement plus vite qu’une agence classique. Si vous avez une date butoir (ouverture, salon, saison…), dites-le dès le départ.",
     s:['Demander un devis','Prendre rendez-vous']},
    {id:'paiement',r:[/\bacompte\b/,/\bpaiement\b/,/\bpayer\b/,/\bvirement\b/,/\breglement\b/,/\bconditions\b/,/\bcgv\b/,/\bcontrat\b/],
     a:"Pour les prestations : devis gratuit valable 30 jours, acompte de 30 % à la commande, solde à la livraison, paiement par virement. Nom de domaine, hébergement et licences de tiers ne sont pas inclus. Pour les logiciels du Store, le paiement se fait en ligne par carte (Stripe). Toutes les conditions : /cgv/",
     s:['Remboursement','Demander un devis']},
    {id:'store',r:[/\bstore\b/,/\bboutique\b/,/\blogiciels?\b/,/\bacheter\b/,/\btelecharg/,/\bproduits?\b/],
     a:"Le Store de Lymna.fr propose des logiciels prêts à l’emploi : /store/\n• **VoltDJ** : console DJ à deux platines, 9,90 € la licence à vie — /store/voltdj/\n• **Lymna Caisse** : caisse tactile pour restaurants, 39 €/mois par caisse — /store/lymna-caisse/\n• **Quiz Famille TV** et **Cap sur la 6e !** : gratuits — /store/famille/",
     s:['Parlez-moi de VoltDJ','Parlez-moi de Lymna Caisse']},
    {id:'voltdj',r:[/\bvolt ?dj\b/,/\bdj\b/,/\bmix/,/\bplatines?\b/,/\bautomix\b/,/\bmidi\b/,/\bsoiree\b/],
     a:"**VoltDJ** est une console DJ complète : deux platines, table de mixage, synchronisation du tempo, automix qui enchaîne les morceaux tout seul, compatible contrôleurs MIDI. Elle fonctionne sur Windows, macOS et dans Chrome/Edge, même sans Internet. **9,90 € la licence à vie**, paiement sécurisé par carte, clé reçue par e-mail. Présentation et achat : /store/voltdj/",
     s:['Je n’ai pas reçu ma clé','Remboursement']},
    {id:'licence',r:[/\blicence\b/,/\bcle\b/,/\bactivation\b/,/\bactiver\b/,/\bpas recu\b/,/\bcode\b/],
     a:"Après l’achat de VoltDJ, la clé de licence est envoyée automatiquement à l’adresse e-mail saisie lors du paiement, en général en moins d’une minute. Pensez à vérifier vos courriers indésirables. Si vous ne la trouvez pas, écrivez à contact@lymna.fr en indiquant l’e-mail utilisé pour l’achat : nous vous la renvoyons rapidement.",
     s:['Parlez-moi de VoltDJ','Contacter Lymna.fr']},
    {id:'caisse',r:[/\bcaisses?\b/,/\brestaurants?\b/,/\brestaurateur/,/\bencaiss/,/\bbar\b/,/\bnf ?525\b/,/\banti-?fraude\b/,/\bticket z\b/,/\btitres?[- ]restaurant/],
     a:"**Lymna Caisse** est une caisse tactile pour restaurants et bars, sur tablette : commandes par table, écran cuisine, partage d’addition, titres-restaurant, clôtures Z et exports comptables, conforme à la loi anti-fraude TVA (attestation fournie). **39 €/mois par caisse** ou 390 €/an, mise en service 190 € (installation, import de votre carte, formation). Vous pouvez l’essayer en ligne : /store/lymna-caisse/",
     s:['Essayer la démo','Demander une démo'],cta:true},
    {id:'demo',r:[/\bdemo\b/,/\bessayer\b/,/\btester\b/,/\bessai\b/],
     a:"Vous pouvez essayer Lymna Caisse directement dans votre navigateur : /store/lymna-caisse/demo/\nPour une démonstration personnalisée sur votre propre carte, en visio ou dans votre établissement en Dordogne, prenez rendez-vous : /#rdv",
     s:['Prendre rendez-vous']},
    {id:'famille',r:[/\bfamille\b/,/\benfants?\b/,/\b6e\b/,/\bsixieme\b/,/\bcm2\b/,/\bcahier de vacances\b/,/\beducati/],
     a:"Deux applications gratuites pour la famille : **Cap sur la 6e !**, un cahier de vacances CM2 interactif (72 défis et une chasse au trésor), et **Quiz Famille TV**, un quiz qui s’adapte à l’âge de chaque joueur, à jouer sur la télé. À découvrir ici : /store/famille/",
     s:['Voir le Store']},
    {id:'rembourse',r:[/\brembours/,/\bretract/,/\bannul/,/\bresili/],
     a:"Pour un achat dans le Store (VoltDJ…), vous pouvez vous rétracter sous 14 jours, sans frais ni justification, directement ici : /store/retractation/ (accusé de réception immédiat). Le remboursement intervient au plus tard 14 jours après la demande. Conditions : /remboursement/\nPour Lymna Caisse, la résiliation se fait depuis la caisse, au plus tard 15 jours avant l’échéance.",
     s:['Contacter Lymna.fr']},
    {id:'rdv',r:[/\brendez[- ]?vous\b/,/\brdv\b/,/\bvisio\b/,/\bmeet\b/,/\bcreneaux?\b/,/\bhoraires?\b/,/\bdisponib/,/\brencontrer\b/,/\bappel\b/],
     a:"Le rendez-vous visio est gratuit et dure 30 minutes, sur Google Meet. Créneaux : lundi et mardi 15h-18h, mercredi 9h-11h et 14h-18h, jeudi et vendredi 15h-17h. Vous choisissez directement votre horaire dans la section Rendez-vous : /#rdv",
     s:[],cta:true},
    {id:'contact',r:[/\bcontact/,/\btelephone\b/,/\btel\b/,/\be-?mail\b/,/\bmail\b/,/\bjoindre\b/,/\bappeler\b/,/\bnumero\b/,/\bhumain\b/,/\bquelqu un\b/,/\bconseiller\b/],
     a:"Vous pouvez joindre Loïc directement : **contact@lymna.fr** ou **07 65 65 22 12**. Vous pouvez aussi remplir le formulaire « Parlons de votre projet » sur la page d’accueil, ou me laisser vos coordonnées ici pour être rappelé.",
     s:[],cta:true},
    {id:'zone',r:[/\bdordogne\b/,/\bbergerac\b/,/\bperigueux\b/,/\bou (etes|se trouve|vous trouver)/,/\b(etes|est|situes?|bases?) ou\b/,/\badresse\b/,/\bdeplac/,/\bregion\b/,/\bintervenez\b/,/\bloin\b/,/\bthenac\b/,/\bou\b.*\b(situe|base)/],
     a:"Lymna.fr est basée à Thénac (24240), près de Bergerac en Dordogne. Nous travaillons à distance avec des clients partout en France, en visio, et nous pouvons nous déplacer en Dordogne et alentours pour une installation ou une formation sur place.",
     s:['Prendre rendez-vous','Quels sont vos services ?']},
    {id:'exemple',r:[/\bexemples?\b/,/\brealisations?\b/,/\bportfolio\b/,/\breferences?\b/,/\bclients?\b/,/\briff\b/,/\bdeja fait\b/],
     a:"Une réalisation à découvrir : le site du restaurant **Le Riff**, à Sigoulès-et-Flaugeac : /le-riff/\nLes logiciels du Store (VoltDJ, Lymna Caisse, Quiz Famille TV…) sont aussi entièrement conçus par Lymna.fr : /store/",
     s:['Combien coûte un site ?','Voir le Store']},
    {id:'ia',r:[/\bintelligence artificielle\b/,/\b(l ?ia|une ia|l ai)\b/,/\bchatgpt\b/,/\bclaude\b/,/\bgemini\b/,/\bmistral\b/,/\bchatbot\b/,/\bassistant ia\b/],
     a:"L’IA nous permet de concevoir plus vite (textes, maquettes, code) et de proposer des outils intelligents à nos clients : chatbot comme celui-ci, tri automatique des e-mails, rédaction de comptes rendus… Toujours avec une vérification humaine. Nos actualités IA sont ici : /actualites/\nVous aimeriez utiliser l’IA dans votre activité ?",
     s:['Automatiser mes tâches','Prendre rendez-vous']},
    {id:'rgpd',r:[/\brgpd\b/,/\bdonnees\b/,/\bconfidentialit/,/\bcookies?\b/,/\bvie privee\b/],
     a:"Vos données restent en Europe autant que possible et ne sont jamais revendues. Ce chat ne conserve pas les conversations. Les détails sont dans notre politique de confidentialité : /confidentialite/",
     s:[]},
    {id:'hebergement',r:[/\bheberg/,/\bnom de domaine\b/,/\bdomaine\b/,/\bserveur\b/],
     a:"Le nom de domaine et l’hébergement sont souscrits à votre nom (comptez en général quelques dizaines d’euros par an) : vous restez propriétaire de votre site. Nous vous aidons à les choisir et à tout configurer.",
     s:['Combien coûte un site ?']},
    {id:'merci',r:[/\bmerci\b/,/\bau revoir\b/,/\bbonne (journee|soiree)\b/,/\bc est tout\b/,/\bparfait\b/,/\bsuper\b/,/^ok\b/],
     a:"Avec plaisir ! N’hésitez pas si vous avez une autre question.",s:[]}
  ];
  var SUG={'Voir le Store':'/store/','Essayer la démo':'/store/lymna-caisse/demo/','Voir une réalisation':'/le-riff/'};
  function intent(q){var n=norm(q),best=null,bs=0;
    for(var i=0;i<K.length;i++){var sc=0;for(var j=0;j<K[i].r.length;j++)if(K[i].r[j].test(n))sc++;
      if(K[i].id==='salut'||K[i].id==='merci')sc*=0.5; /* « bonjour, combien coûte un site ? » -> la vraie question l'emporte */
      if(sc>bs){bs=sc;best=K[i];}}
    return best;}
  function local(q){var k=intent(q);
    if(!k){
      return {a:"Je ne suis pas certain de bien comprendre votre question. Je peux vous renseigner sur nos services (sites web, automatisations, applications, marketing), nos tarifs, la maintenance, les logiciels du Store (VoltDJ, Lymna Caisse) ou la prise de rendez-vous. Vous pouvez aussi poser votre question directement à Loïc : contact@lymna.fr ou 07 65 65 22 12.",s:['Quels sont vos services ?','Combien coûte un site ?','Voir le Store'],cta:false};}
    lastIntent=k.id;return {a:k.a,s:k.s||[],cta:!!k.cta};}

  /* ---------- affichage ---------- */
  function esc(t){return t.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');}
  function fmt(t){var h=esc(t).replace(/\*\*(.+?)\*\*/g,'<b>$1</b>');
    h=h.replace(/\b([a-z0-9._-]+@lymna\.fr)\b/gi,'<a href="mailto:$1">$1</a>');
    h=h.replace(/\b(07 65 65 22 12)\b/g,'<a href="tel:+33765652212">$1</a>');
    h=h.replace(/https?:\/\/(?:www\.)?lymna\.fr(\/[\w\-\/#.?=]*)?/gi,function(m,p){return '<a href="'+(p||'/')+'">'+m.replace(/^https?:\/\//,'')+'</a>';});
    h=h.replace(/(^|[\s(:«])(\/(?:[a-z0-9-]+\/)+(?:#[a-z0-9-]+)?|\/#[a-z0-9-]+)(?=[\s).,;!?»]|$)/gim,function(m,a,p){return a+'<a href="'+p+'">'+p+'</a>';});
    return h.replace(/\n/g,'<br>');}
  function add(who,text){var d=document.createElement('div');d.className='cb-m '+(who==='u'?'cb-u':'cb-b');if(who==='u')d.textContent=text;else d.innerHTML=fmt(text);log.appendChild(d);log.scrollTop=log.scrollHeight;return d;}
  function chips(list){list=list||['Quels sont vos services ?','Combien coûte un site ?','Voir le Store','Prendre rendez-vous'];if(!list.length)return;
    var old=log.querySelectorAll('.cb-chips');for(var i=0;i<old.length;i++)old[i].remove();
    var w=document.createElement('div');w.className='cb-chips';list.forEach(function(t){var b=document.createElement('button');b.type='button';b.className='cb-chip';b.textContent=t;b.onclick=function(){w.remove();
      if(t==='Prendre rendez-vous'||t==='Demander une démo'){goRdv();return;}
      if(t==='Contacter Lymna.fr'||t==='Demander un devis'){ask(t==='Demander un devis'?'Je voudrais un devis':'Comment vous contacter ?');return;}
      if(SUG[t]){location.href=SUG[t];return;}ask(t);};w.appendChild(b);});log.appendChild(w);log.scrollTop=log.scrollHeight;}
  function goRdv(){panel.classList.remove('open');fab.setAttribute('aria-expanded','false');if(!document.getElementById('rdv')){location.href='/#rdv';return;}location.hash='';setTimeout(function(){location.hash='#rdv';},30);}
  function cta(){if(ctaShown)return;ctaShown=true;var c=document.createElement('div');c.className='cb-cta';c.innerHTML='<p><b>Et maintenant ?</b> Choisissez ce qui vous convient :</p>';
    var a=document.createElement('button');a.type='button';a.className='cb-btn';a.textContent='📅 Prendre un rendez-vous visio (30 min)';a.onclick=goRdv;
    var b=document.createElement('button');b.type='button';b.className='cb-btn g';b.textContent='✉️ Laisser mes coordonnées';b.onclick=function(){c.remove();ctaShown=false;coord();};
    c.appendChild(a);c.appendChild(b);log.appendChild(c);log.scrollTop=log.scrollHeight;}
  function coord(){var c=document.createElement('form');c.className='cb-cta cb-form';c.innerHTML='<p>Laissez-nous vos coordonnées, nous vous recontactons rapidement.</p><input name="nom" placeholder="Nom / Entreprise" required autocomplete="organization"><input name="email" type="email" placeholder="Adresse e-mail" required autocomplete="email"><input name="tel" type="tel" placeholder="Téléphone (facultatif)" autocomplete="tel"><textarea name="besoin" rows="2" placeholder="Votre projet en quelques mots"></textarea><input name="website" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px"><button class="cb-btn" type="submit">Envoyer</button><p class="st" style="min-height:1em"></p>';
    c.onsubmit=function(e){e.preventDefault();var st=c.querySelector('.st'),btn=c.querySelector('button');if(!c.checkValidity()){st.textContent='Nom et e-mail valides requis.';st.style.color='#fca5a5';return;}
      var fd=new FormData();fd.append('nom',c.nom.value);fd.append('email',c.email.value);fd.append('website',c.website.value);fd.append('categorie','global');fd.append('source','chat');fd.append('tel',c.tel.value||'');fd.append('t',Date.now()-(window.T0||Date.now()-5000));
      var tr=hist.slice(-8).map(function(m){return (m.role==='user'?'Visiteur : ':'Assistant : ')+m.content;}).join('\n');
      fd.append('besoin','[Demande via le chat du site — page '+location.pathname+']\nTéléphone : '+(c.tel.value||'non renseigné')+'\n\nMessage : '+(c.besoin.value||'—')+'\n\nExtrait de la conversation :\n'+tr.slice(0,2500));
      btn.disabled=true;st.style.color='#94A3B8';st.textContent='Envoi…';
      fetch('/contact.php',{method:'POST',body:fd,headers:{'X-Requested-With':'fetch'}}).then(function(r){if(!r.ok)throw 0;return r.json();}).then(function(j){if(!j.ok)throw 0;c.remove();add('b','Merci ! Votre demande est bien envoyée, nous revenons vers vous rapidement. 🙂');})
      .catch(function(){btn.disabled=false;st.style.color='#fca5a5';st.innerHTML='L’envoi a échoué. Écrivez-nous à <a href="mailto:contact@lymna.fr">contact@lymna.fr</a> ou appelez le 07 65 65 22 12.';});};
    log.appendChild(c);log.scrollTop=log.scrollHeight;c.nom.focus();}

  /* ---------- conversation ---------- */
  function ask(q){if(busy||!q)return;busy=true;send.disabled=true;
    var old=log.querySelectorAll('.cb-chips');for(var i=0;i<old.length;i++)old[i].remove();
    add('u',q);hist.push({role:'user',content:q});nUser++;
    var t=add('b','');t.innerHTML='<span class="cb-dots"><span></span><span></span><span></span></span>';
    function show(txt,wantCta,sug){t.innerHTML=fmt(txt);hist.push({role:'assistant',content:txt});busy=false;send.disabled=false;
      var closing=/merci|au revoir|bonne (journ|soir)|c.est tout|rien d.autre/i.test(q);
      if(!ctaShown&&(wantCta||(closing&&nUser>1)||nUser>=5))cta();else if(sug&&sug.length)chips(sug);
      log.scrollTop=log.scrollHeight;inp.focus();}
    function fallback(){live=false;var r=local(q);show(r.a,r.cta,r.s);}
    if(live===false){setTimeout(fallback,450);return;}
    var ctl=new AbortController(),to=setTimeout(function(){ctl.abort();},30000);
    fetch('/chat.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({messages:hist.slice(-16),page:location.pathname,titre:document.title,website:''}),signal:ctl.signal})
     .then(function(r){return r.json().then(function(j){return {s:r.status,j:j};});})
     .then(function(o){clearTimeout(to);if(o.j&&o.j.ok){live=true;show(o.j.reply,o.j.cta,o.j.suggestions||[]);}else if(o.s===429){show('Vous avez posé beaucoup de questions : pour aller plus loin, prenons rendez-vous ou laissez-nous vos coordonnées.',true);}else fallback();})
     .catch(function(){clearTimeout(to);fallback();});}
  function open(){panel.classList.add('open');fab.setAttribute('aria-expanded','true');if(!started){started=true;add('b','Bonjour ! Je suis l’assistant de Lymna.fr. Posez-moi vos questions sur nos services, nos tarifs, nos logiciels ou votre projet : je vous réponds tout de suite.');chips();}setTimeout(function(){inp.focus();},50);}
  function close(){panel.classList.remove('open');fab.setAttribute('aria-expanded','false');}
  fab.onclick=function(){panel.classList.contains('open')?close():open();};
  document.getElementById('cb-x').onclick=close;
  document.addEventListener('keydown',function(e){if(e.key==='Escape'&&panel.classList.contains('open'))close();});
  form.onsubmit=function(e){e.preventDefault();var q=inp.value.trim();if(!q)return;inp.value='';ask(q);};
})();
