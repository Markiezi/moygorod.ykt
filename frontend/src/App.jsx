import { Route, Routes } from 'react-router-dom';
import Layout from './Layout';
import ArticlePage from './pages/ArticlePage';
import BonusShop from './pages/BonusShop';
import ForgotPassword from './pages/ForgotPassword';
import Fundraising from './pages/Fundraising';
import Home from './pages/Home';
import MiniGames from './pages/MiniGames';
import Login from './pages/Login';
import NewsPage from './pages/NewsPage';
import Moderation from './pages/Moderation';
import Propose from './pages/Propose';
import Profile from './pages/Profile';
import ResetPassword from './pages/ResetPassword';
import Volunteer from './pages/Volunteer';
import VotePage from './pages/VotePage';
import Votes from './pages/Votes';

export default function App() {
  return (
    <Layout>
      <Routes>
        <Route path="/" element={<Home />} />
        <Route path="/votes" element={<Votes />} />
        <Route path="/votes/:slug" element={<VotePage />} />
        <Route path="/propose" element={<Propose />} />
        <Route path="/profile" element={<Profile />} />
        <Route path="/news" element={<NewsPage />} />
        <Route path="/fundraising" element={<Fundraising />} />
        <Route path="/news/:slug" element={<ArticlePage />} />
        <Route path="/volunteer" element={<Volunteer />} />
        <Route path="/games/bonuses" element={<BonusShop />} />
        <Route path="/games" element={<MiniGames />} />
        <Route path="/login" element={<Login />} />
        <Route path="/forgot-password" element={<ForgotPassword />} />
        <Route path="/reset-password" element={<ResetPassword />} />
        <Route path="/moderation" element={<Moderation />} />
      </Routes>
    </Layout>
  );
}
