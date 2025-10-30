import React, { useState } from "react";
import { createPost } from "../api/post";
import { useAuth } from "../context/AuthContext";

export const PostInput: React.FC = () => {
  const [content, setContent] = useState("");
  const [loading, setLoading] = useState(false);
  const { user } = useAuth();

  const handlePost = async () => {
    if (!content.trim()) return;
    if (!user) return;

    setLoading(true);
    navigator.geolocation.getCurrentPosition(async (pos) => {
      try {
        await createPost({
          userId: user.userId,
          content,
          lat: pos.coords.latitude,
          lng: pos.coords.longitude,
        });
        setContent("");
        window.location.reload();
      } catch (e) {
        console.error("Failed to create the post:", e);
      } finally {
        setLoading(false);
      }
    });
  };

  return (
    <div
      className="flex flex-col gap-3 items-center rounded-2xl"
      style={{
        paddingLeft: "1rem",
        paddingRight: "1rem",
      }}
    >
      <textarea
        value={content}
        onChange={(e) => setContent(e.target.value)}
        placeholder="What's happening nearby?"
        rows={3}
        className="resize-none w-full"
        style={{
          border: "1px solid #ccc",
          padding: "0.75rem",
        }}
      />
      <button
        onClick={handlePost}
        disabled={loading}
      >
        {loading ? "Posting..." : "Post"}
      </button>
    </div>
  );
};
