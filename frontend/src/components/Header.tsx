import React from "react";
import { useAuth } from "../context/AuthContext";
import { useNavigate } from "react-router-dom";

export const Header: React.FC = () => {
  const { isLoggedIn, logout, user } = useAuth();
  const navigate = useNavigate();

  return (
    <header
      className="flex flex-row gap-3 justify-between items-center"
      style={{
        padding: "1rem",
        borderBottom: "1px solid #ddd",
      }}
    >
      <h2
        className="text-lg font-bold"
        onClick={() => navigate("/")}
        style={{ cursor: "pointer"}}
      >
        OverShare
      </h2>

      <div className="flex flex-row gap-2">
        {isLoggedIn  ? (
          <>
            <button
              onClick={() => navigate(`/profile/${user?.userId}`)}
            >
              Profile
            </button>
            <button
              onClick={() => { logout(); navigate("/"); }}
            >
              Logout
            </button>
          </>
        ) : (
          <button
            onClick={() => navigate("/login")}
          >
            Login
          </button>
        )}
      </div>
    </header>
  );
};
