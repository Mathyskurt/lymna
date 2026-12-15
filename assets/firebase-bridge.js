/**
 * Pont Central Firebase — Lymna.fr
 * Déposer ce fichier unique dans : /www/assets/firebase-bridge.js sur Amen.fr
 * Connecte automatiquement : le Centre de Commandement, la page Actualités IA et le Store (VoltDJ / Paddle).
 */
(function () {
  window.LYMNA_FIREBASE_CONFIG = {
    apiKey: "AIzaSyAxjWlsEYprSAVqDJOVECYBceJvqgThIe4",
    authDomain: "lymna-c469f.firebaseapp.com",
    projectId: "lymna-c469f",
    storageBucket: "lymna-c469f.firebasestorage.app",
    messagingSenderId: "300354545407",
    appId: "1:300354545407:web:28183808184a7bceeb4eca"
  };

  window.getLymnaFirestore = function () {
    try {
      if (typeof window.firebase === "undefined") return null;
      const app = firebase.apps.length
        ? firebase.app()
        : firebase.initializeApp(window.LYMNA_FIREBASE_CONFIG);
      return firebase.firestore(app);
    } catch (err) {
      console.warn("[Lymna Firebase Bridge] Erreur d'initialisation :", err);
      return null;
    }
  };
})();