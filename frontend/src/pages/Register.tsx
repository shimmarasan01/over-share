import React, { useState } from "react";
import { useNavigate } from "react-router-dom";
import { register } from "../api/auth";
import { Link } from "react-router-dom";

export const Register: React.FC = () => {
  const [username, setUsername] = useState("");
  const [password, setPassword] = useState("");
  const [error, setError] = useState<string | null>(null);
  const [success, setSuccess] = useState<string | null>(null);
  const navigate = useNavigate();

  const handleRegister = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(null);
    setSuccess(null);

    try {
      await register(username, password);
      setSuccess("Registration successful! You can now log in.");
      setTimeout(() => navigate("/login"), 1500);
    } catch (err: any) {
      const msg = err.response?.data?.error || "Registration failed";
      setError(msg);
    }
  };

  return (
    <div className="flex flex-col gap-6 items-center justify-center h-full w-full">
      <h2 className="text-lg font-bold">OverShare</h2>
      <form onSubmit={handleRegister} className="flex flex-col gap-3 w-64 items-center">
        <input
          type="text"
          placeholder="Username"
          value={username}
          onChange={(e) => setUsername(e.target.value)}
          required
          className="p-2 border rounded w-full"
        />
        <input
          type="password"
          placeholder="Password"
          value={password}
          onChange={(e) => setPassword(e.target.value)}
          required
          className="p-2 border rounded w-full"
        />
        <button
          type="submit"
          className="bg-blue-500 text-white p-2 rounded"
        >
          Register
        </button>
        {error && <p style={{ color: "red" }}>{error}</p>}
        {success && <p style={{ color: "green" }}>{success}</p>}
      </form>
      <p>
        Already have an account?{" "}
        <Link to="/login" style={{ color: "#007bff" }}>
          Login
        </Link>
      </p>
    </div>
  );
};

export default Register;
