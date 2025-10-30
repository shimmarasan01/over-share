# OverShare

A microblogging web application that connects users through geographical proximity rather than followers. Users can post short messages, react to nearby posts, and explore what people around them are talking about.

---

## 🚀 Features

### 🗺️ Location-based Feed
Users can view posts created by others within a radius. The feed automatically adjusts based on user location.

### 💬 Microblogging Posts
Create short posts in a clean interface. Each post includes the content, distance from the user, and reaction counts.

### 👤 Public Profiles
Every user has a public profile page where others can see their posts, bio, and name.

### ❤️ Reaction
Users can react to nearby posts with simple emoji-based reaction.

---

## 📸 Screenshots

<img width="250" height="850" alt="1" src="https://github.com/user-attachments/assets/9afb306b-2f97-44b2-a35c-016cb0d44b0a" />
<img width="250" height="850" alt="2" src="https://github.com/user-attachments/assets/e50f6ba1-77b2-4ff0-b750-646e2bf4df18" />
<img width="250" height="850" alt="3" src="https://github.com/user-attachments/assets/654ca97b-faa7-46a2-844b-963e5b424303" />

---

## ⚙️ Setup

### 1. Build the containers
```
docker compose up --build
```

### 2. Run the database migration
```
docker exec -it symfony-backend php bin/console app:dynamodb:migrate
```

### 3. Open the application
After everything is up and running, open your browser and go to http://localhost:5173/
