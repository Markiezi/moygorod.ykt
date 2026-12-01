import { Route, Routes } from 'react-router-dom';
import Layout from './Layout';
import ArticlePage from './pages/ArticlePage';
import Home from './pages/Home';
import Login from './pages/Login';
import NewsPage from './pages/NewsPage';
import Moderation from './pages/Moderation';
import Propose from './pages/Propose';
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
        <Route path="/news" element={<NewsPage />} />
        <Route path="/news/:slug" element={<ArticlePage />} />
        <Route path="/volunteer" element={<Volunteer />} />
        <Route path="/login" element={<Login />} />
        <Route path="/moderation" element={<Moderation />} />
      </Routes>
    </Layout>
  );
}
