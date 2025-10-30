import { useState } from "react";
import { useNavigate } from "react-router-dom";
import { useAuth } from "../context/AuthContext";
import { login } from "../api/auth";
import { Link } from "react-router-dom";

export default function Login() {
  const [username, setUsername] = useState("");
  const [password, setPassword] = useState("");
  const { setAuth } = useAuth();
  const navigate = useNavigate();

  const handleLogin = async (e: React.FormEvent) => {
    e.preventDefault();
    try {
      const res = await login(username, password);
      const { token, user } = res.data;
      setAuth(token, user);
      navigate("/");
    } catch {
      alert("Invalid credentials");
    }
  };

  return (
    <div
      className="flex flex-col gap-6 items-center justify-center h-full w-full"
    >
      <h2 className="text-lg font-bold">OverShare</h2>
      <form
        onSubmit={handleLogin}
        className="flex flex-col gap-3 w-64 items-center"
      >
        <input
          value={username}
          onChange={(e) => setUsername(e.target.value)}
          placeholder="Username"
          className="p-2 border rounded w-full"
        />
        <input
          type="password"
          value={password}
          onChange={(e) => setPassword(e.target.value)}
          placeholder="Password"
          className="p-2 border rounded w-full"
        />
        <button type="submit" className="bg-blue-500 text-white p-2 rounded">
          Login
        </button>
      </form>
      <p>
        Don't have an account?{" "}
        <Link to="/register" style={{ color: "#007bff" }}>
          Register
        </Link>
      </p>
    </div>
  );
}
