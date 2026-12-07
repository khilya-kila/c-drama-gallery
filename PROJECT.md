# C-Drama Gallery ♡

## 1. Project Overview

C-Drama Gallery is a personal Chinese drama
collection, tracker, and visual journal.

The application allows users to:

- Manage Chinese drama collections.
- Track watching progress.
- Save favorite actors and actresses.
- Write visual reviews.
- Create drama scrapbooks.
- Save quotes and OSTs.
- View personal watching statistics.

## 2. Tech Stack

- Laravel 13
- PHP 8.3+
- Vue 3
- Inertia.js
- Tailwind CSS 4
- MySQL / MariaDB
- Vite
- Git and GitHub

## 3. Design Direction

Inspired by Wattpad and editorial websites.

### Light Mode

- Warm cream
- Blush pink
- Dusty rose

### Dark Mode

- Deep plum
- Muted rose
- Warm ivory

### Layout

- Left sidebar navigation
- Top navigation
- Cinematic hero banner
- Rounded poster cards
- Editorial typography
- Responsive design

### Typography

- Cormorant Garamond
- DM Sans

## 4. Drama Status

Only three statuses are allowed:

- watching
- completed
- plan_to_watch

Do not add:

- Dropped
- On Hold
- Star ratings
- Numerical ratings

## 5. Main Modules

1. Dashboard
2. My Library
3. Drama Details
4. Actors & Actresses
5. Reviews
6. Scrapbook
7. Quotes
8. OST Collection
9. Statistics
10. Settings

## 6. Multi-user Architecture

The application starts as a personal application
but must support future multi-user development.

Personal data must be associated with user_id.

Shared catalog data:

- Dramas
- Actors
- Genres
- Platforms

Personal data:

- Watching status
- Progress
- Reviews
- Favorites
- Scrapbooks
- Quotes

## 7. Development Rules

- Inspect existing files before editing.
- Follow Laravel conventions.
- Use reusable Vue components.
- Keep code modular and readable.
- Validate user inputs.
- Protect user-specific data.
- Use proper database relationships.
- Do not duplicate existing components.
- Never expose secrets.
- Preserve existing working features.
- Test changes before completing tasks.

## 8. UI/UX Rules

- Maintain consistent light and dark themes.
- Use cinematic drama posters.
- Keep the pink accent consistent.
- No generic admin dashboard appearance.
- Keep cards visually balanced.
- Make the application responsive.
- Do not introduce rating systems.

## 9. Git Rules

- Keep .env out of Git.
- Keep node_modules out of Git.
- Keep vendor out of Git.
- Never commit passwords or API keys.
- Use meaningful commit messages.
