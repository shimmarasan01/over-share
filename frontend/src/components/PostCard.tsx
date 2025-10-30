import React, { useState } from "react";
import { useAuth } from "../context/AuthContext";
import { toggleReaction } from "../api/post";
import { Link } from "react-router-dom";

type PostCardProps = {
  postId: string;
  userId: string;
  username?: string;
  content: string;
  lat: number;
  lng: number;
  distance: number;
  createdAt: number;
  reactions?: Record<string, number>;
  userReaction?: string | null;
};

const REACTIONS = ["❤️"];

export const PostCard: React.FC<PostCardProps> = ({
  postId,
  userId,
  username,
  content,
  lat,
  lng,
  distance,
  createdAt,
  reactions: initialReactions = {},
  userReaction: initialUserReaction = null,
}) => {
  const { user } = useAuth();
  const [reactions, setReactions] = useState<Record<string, number>>(initialReactions);
  const [userReaction, setUserReaction] = useState<string | null>(initialUserReaction);

  const date = new Date(createdAt * 1000).toLocaleString();

  const handleReact = async (emoji: string) => {
    if (!user) {
      alert("You must be logged in to react.");
      return;
    }

    const isSame = userReaction === emoji;

    setReactions((prev) => {
      const newReactions = { ...prev };

      if (isSame) {
        newReactions[emoji] = Math.max(0, (newReactions[emoji] || 1) - 1);
        return newReactions;
      }

      // If user already reacted, decrement it
      if (userReaction && newReactions[userReaction]) {
        newReactions[userReaction] = Math.max(0, newReactions[userReaction] - 1);
      }
      // Else, increment it
      newReactions[emoji] = (newReactions[emoji] || 0) + 1;
      
      return newReactions;
    });

    setUserReaction(isSame ? null : emoji);

    try {
      await toggleReaction(postId, emoji, user.userId);
    } catch (err) {
      console.error("Failed to perform reaction:", err);
    }
  };

  return (
    <div
      className="flex flex-col gap-3"
    > 
      <p className="font-semibold">
        <Link to={`/profile/${userId}`} style={{ color: "#007bff" }}>
          @{username || userId}
        </Link>
      </p>
      <p
        className="flex justify-center items-center wrap-anywhere"
        style={{ height: "10em" }}
      >{content}
      </p>
      <p className="text-sm" style={{ color: "#888" }}>{date}</p>
      {lat !== undefined && lng !== undefined && (
        <p className="text-sm" style={{ color: "#aaa" }}>
          📍 {distance}KM
        </p>
      )}
      <div
        className="flex justify-center"
      >
        {REACTIONS.map((emoji) => (
          <button
            key={emoji}
            onClick={() => handleReact(emoji)}
            className="rounded-lg cursor-pointer"
            style={{
              padding: "0.5rem 0.8rem",
              border: "1px solid #ddd",
              backgroundColor: userReaction === emoji ? "#222" : "transparent",
              color: userReaction === emoji ? "#fff" : "#000",
              transition: "0.2s",
            }}
          >
            {emoji} {reactions[emoji] || 0}
          </button>
        ))}
      </div>
    </div>
  );
};
