import React from "react";
import { Header } from "../components/Header";
import { Feed } from "../pages/Feed";
import { PostInput } from "../components/PostInput";
import { useAuth } from "../context/AuthContext";

export const Home: React.FC = () => {
  const { isLoggedIn } = useAuth();

  return (
    <div className="flex flex-col w-full gap-9" style={{ margin: "0 auto", minHeight: "0" }}>
      <Header />
      {isLoggedIn && <PostInput />}
      <Feed autoFetch={true} />
    </div>
  );
};
