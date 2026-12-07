# RaceHub — Event & Runner Registration Platform

A full-stack web application for discovering running events, managing participant registrations, and tracking event analytics.

## Key Features                       
- **Event Discovery & Registration:** Browse upcoming events and complete streamlined runner registrations.
- **Admin Authentication:** Secure login and role-based access control powered by Laravel Sanctum.
- **Event Management:** Create, update, and manage event schedules and participant lists.
- **Analytics Dashboard:** Visual registration metrics and insights built with Chart.js.

## Tech Stack                                 
- **Frontend:** Vue 3, Vite, JavaScript, HTML5, CSS3, Chart.js
- **Backend:** PHP, Laravel 13, Laravel Sanctum, REST APIs
- **Database:** MariaDB / MySQL

## Local Setup                                

### Frontend                                
```bash
npm install
npm run dev
```

### Backend                                   
```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```
