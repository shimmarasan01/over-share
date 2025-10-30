import React, { useEffect, useState } from "react";
import { fetchFeed } from "../api/feed";
import { PostCard } from "../components/PostCard";
import { useAuth } from "../context/AuthContext";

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

type FeedProps = {
  posts?: Post[];
  autoFetch?: boolean;
};

export const Feed: React.FC<FeedProps> = ({ posts: externalPosts, autoFetch = false }) => {
  const [posts, setPosts] = useState<Post[]>(externalPosts || []);
  const [loading, setLoading] = useState(autoFetch);
  const [error, setError] = useState<string | null>(null);
  const { user } = useAuth();

  useEffect(() => {
    if (!autoFetch) return;

    navigator.geolocation.getCurrentPosition(
      async (pos) => {
        try {
          const { latitude, longitude } = pos.coords;
          const res = await fetchFeed(latitude, longitude, 500, user?.userId);
          setPosts(res.data.posts || []);
        } catch (err) {
          setError("Failed to load feed");
        } finally {
          setLoading(false);
        }
      },
      () => {
        setError("Geolocation denied");
        setLoading(false);
      }
    );
  }, [autoFetch, user]);

  if (loading) return <p style={{ margin: "2rem auto", padding: "1rem" }}>Loading nearby posts...</p>;
  if (error) return <p style={{ margin: "2rem auto", padding: "1rem" }}>{error}</p>;

  return (
    <div className="flex flex-col gap-9" style={{ minHeight: "0" }}>
      <h2 className="text-lg font-bold">Feed</h2>
      <div
        className="flex flex-col gap-9"
        style={{ paddingLeft: "1rem", paddingRight: "1rem", overflow: "scroll", scrollbarWidth: "none" }}
      >
        {posts.length === 0 ? (
          <p>No posts found.</p>
        ) : (
          posts.map((p) => <PostCard key={p.postId} {...p} />)
        )}
      </div>
    </div>
  );
};

export default Feed;
