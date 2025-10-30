import React, { useEffect, useState } from "react";
import { useParams } from "react-router-dom";
import { fetchUser, fetchUserHistory, updateUser } from "../api/user";
import { Feed } from "../pages/Feed";
import { useAuth } from "../context/AuthContext";
import { Header } from "../components/Header";

type User = {
  userId: string;
  username: string;
  name: string;
  bio?: string;
};

type Post = {
  postId: string;
  userId: string;
  username: string;
  content: string;
  lat: number;
  lng: number;
  distance: number;
  createdAt: number;
  reactions?: Record<string, number>;
  userReaction?: string | null;
};

export const ProfilePage: React.FC = () => {
  const { userId } = useParams();
  const { user } = useAuth() as any;
  const [profile, setProfile] = useState<User | null>(null);
  const [posts, setPosts] = useState<Post[]>([]);
  const [editing, setEditing] = useState(false);
  const [form, setForm] = useState({ name: "", bio: "" });
  const [loading, setLoading] = useState(true);

  const isOwner = user && user.userId === userId;

  useEffect(() => {
    const load = async () => {
      if (!userId) return;
      try {
        // Fetch user profile info
        const userRes = await fetchUser(userId);
        setProfile(userRes.data);
        setForm({
          name: userRes.data.name || "",
          bio: userRes.data.bio || "",
        });
        // Get current location and fetch posts
        navigator.geolocation.getCurrentPosition(
          async (pos) => {
            try {
              const { latitude, longitude } = pos.coords;
              const postsRes = await fetchUserHistory(userId, latitude, longitude);
              setPosts(postsRes.data.posts || []);
            } catch (err) {
              console.error("Failed to fetch posts with location:", err);
            } finally {
              setLoading(false);
            }
          },
          (err) => {
            console.warn("Geolocation denied or unavailable:", err);
            // Fallback: fetch without location info
            fetchUserHistory(userId, 0, 0).then((postsRes) => {
              setPosts(postsRes.data.posts || []);
              setLoading(false);
            });
          }
        );
      } catch (err) {
        console.error(err);
        setLoading(false);
      }
    };
    load();
  }, [userId]);

  const handleSave = async () => {
    if (!userId) return;
    try {
      await updateUser(userId, form);
      setEditing(false);
      window.location.reload();
    } catch (err) {
      alert("Failed to update profile");
    }
  };

  if (loading) {
    return (
      <div
        className="flex flex-col w-full"
        style={{
          margin: "0 auto",
          minHeight: "0"
        }}
      >
        <Header />
        <div
          className="flex flex-col h-full items-center justify-center" 
        >
          <p>Loading...</p>
        </div>
      </div>
    );
  }

  if (!profile) {
    return (
      <div
        className="flex flex-col w-full"
        style={{
          margin: "0 auto",
          minHeight: "0"
        }}
      >
        <Header />
        <div
          className="flex flex-col h-full items-center justify-center" 
        >
          <p>User not found</p>
        </div>
      </div>
    );
  }

  return (
    <div
      className="flex flex-col w-full gap-9"
      style={{
        margin: "0 auto",
        minHeight: "0"
      }}
    >
     <Header />
     <div
        className="flex flex-col gap-9" 
      >
        <h2 className="text-lg font-bold">Profile</h2>
        <div
          className="flex flex-col gap-3 items-center" 
          style={{
            paddingLeft: "1rem",
            paddingRight: "1rem",
          }}
        >
          {editing ? (
            <div className="flex flex-col gap-3 w-full">
              <input
                value={form.name}
                onChange={(e) => setForm({ ...form, name: e.target.value })}
                placeholder="Name"
                className="p-2 border rounded"
              />
              <textarea
                value={form.bio}
                onChange={(e) => setForm({ ...form, bio: e.target.value })}
                placeholder="Bio"
                className="p-2 border rounded"
              />
              <div className="flex gap-2 justify-center">
                <button onClick={handleSave} className="bg-blue-500 text-white p-2 rounded">
                  Save
                </button>
                <button onClick={() => setEditing(false)} className="bg-gray-300 p-2 rounded">
                  Cancel
                </button>
              </div>
            </div>
          ) : (
            <>
              <div className="flex flex-col gap-1">
                <p className="font-semibold">@{profile.username}</p>
                <p className="text-sm">{profile.name ? profile.name : "No Name"}</p>
                <p className="text-sm" style={{ color: "#888" }}>{profile.bio ? profile.bio : "No Bio"}</p>
              </div>
              {isOwner && (
                <button
                  onClick={() => setEditing(true)}
                  className="bg-blue-500 text-white p-2 rounded"
                >
                  Edit
                </button>
              )}
            </>
          )}
        </div>
      </div>
      <Feed posts={posts} />
    </div>
  );
};

export default ProfilePage;