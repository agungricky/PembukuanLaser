importScripts('https://www.gstatic.com/firebasejs/13.0.0/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/13.0.0/firebase-messaging-compat.js');
importScripts('/js/firebase-config.js');

firebase.initializeApp(self.firebaseWebConfig);

const messaging = firebase.messaging();