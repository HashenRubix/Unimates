import { Route, Routes } from "react-router";
import Layout from "./components/Layout";
import { GuestOnly, RequireAdmin, RequireAuth } from "./components/RouteGuards";
import Login from "./pages/Login";
import Register from "./pages/Register";
import Home from "./pages/Home";
import NewPost from "./pages/NewPost";
import EditPost from "./pages/EditPost";
import PostDetail from "./pages/PostDetail";
import Profile from "./pages/Profile";
import AdminApprovals from "./pages/AdminApprovals";

export default function App() {
  return (
    <Routes>
      <Route element={<GuestOnly />}>
        <Route path="/login" element={<Login />} />
        <Route path="/register" element={<Register />} />
      </Route>

      <Route element={<RequireAuth />}>
        <Route element={<Layout />}>
          <Route path="/" element={<Home />} />
          <Route path="/posts/new" element={<NewPost />} />
          <Route path="/posts/:id" element={<PostDetail />} />
          <Route path="/posts/:id/edit" element={<EditPost />} />
          <Route path="/profile" element={<Profile />} />
          <Route element={<RequireAdmin />}>
            <Route path="/admin/approvals" element={<AdminApprovals />} />
          </Route>
        </Route>
      </Route>
    </Routes>
  );
}