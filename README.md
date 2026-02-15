# chat-unilo

Application de messagerie instantanée (chat) conçue pour un cours de programmation web en BAC 2.

## Stack technique
- **Backend** : PHP (sans framework)
- **Base de données** : MySQL
- **Frontend** : HTML + CSS + Bootstrap 5

## Fonctionnalités
- Inscription et connexion sécurisées (mot de passe hashé)
- Liste des contacts disponibles
- Conversation privée entre deux utilisateurs
- Envoi de message en temps réel (rafraîchissement toutes les 3 secondes)
- Affichage des messages non lus
- Interface épurée, responsive et professionnelle

## Installation
1. Créez une base MySQL puis importez le script SQL :
   ```bash
   mysql -u root -p < database.sql
   ```
2. Configurez les variables de connexion MySQL (optionnel, sinon valeurs par défaut):
   ```bash
   export DB_HOST=127.0.0.1
   export DB_PORT=3306
   export DB_NAME=chat_unilo
   export DB_USER=root
   export DB_PASS=
   ```
3. Lancez le serveur PHP depuis la racine du projet :
   ```bash
   php -S 0.0.0.0:8000
   ```
4. Ouvrez l'application dans le navigateur :
   - `http://localhost:8000`

## Structure
- `index.php` : connexion / inscription
- `chat.php` : interface principale de messagerie
- `api/messages.php` : lecture des messages d'une conversation
- `api/send_message.php` : envoi de message
- `config/database.php` : connexion PDO
- `database.sql` : schéma MySQL
- `assets/style.css` : design personnalisé
