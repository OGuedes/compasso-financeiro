import { lazy, Suspense } from 'react'
import { Link, Navigate, Outlet, Route, Routes, useLocation } from 'react-router-dom'
import Layout from './components/Layout'
import { LoadingState } from './components/Feedback'
import { ProfileToolsProvider, useHasTool, useProfileTools } from './context/ProfileToolsContext'

const Dashboard = lazy(() => import('./pages/Dashboard'))
const Expenses = lazy(() => import('./pages/Expenses'))
const Purchases = lazy(() => import('./pages/Purchases'))
const StatementImport = lazy(() => import('./pages/StatementImport'))
const IncomeGoal = lazy(() => import('./pages/IncomeGoal'))
const Debts = lazy(() => import('./pages/Debts'))
const IrAssets = lazy(() => import('./pages/IrAssets'))
const IrDeductibles = lazy(() => import('./pages/IrDeductibles'))
const Das = lazy(() => import('./pages/Das'))
const Onboarding = lazy(() => import('./pages/Onboarding'))
const Login = lazy(() => import('./pages/Login'))
const Register = lazy(() => import('./pages/Register'))
const TwoFactorSetup = lazy(() => import('./pages/TwoFactorSetup'))
const TwoFactorVerify = lazy(() => import('./pages/TwoFactorVerify'))
const AdminLogin = lazy(() => import('./pages/Admin').then((m) => ({ default: m.AdminLogin })))
const AdminPanel = lazy(() => import('./pages/Admin').then((m) => ({ default: m.AdminPanel })))
const AdminUser = lazy(() => import('./pages/AdminUser'))
const AdminAudit = lazy(() => import('./pages/AdminAudit'))
const Terms = lazy(() => import('./pages/Legal').then((m) => ({ default: m.Terms })))
const Privacy = lazy(() => import('./pages/Legal').then((m) => ({ default: m.Privacy })))
const AccountPending = lazy(() => import('./pages/AccountPending'))
const Profiles = lazy(() => import('./pages/Profiles'))
const CreateProfile = lazy(() => import('./pages/CreateProfile'))

function RequireAuth() {
  const location = useLocation()
  const { info } = useProfileTools()
  const token = localStorage.getItem('compasso_token')
  const hasProfile = Boolean(localStorage.getItem('compasso_active_profile'))
  const onProfiles = location.pathname.startsWith('/perfis')

  if (!token) return <Navigate to="/login" replace />
  if (!hasProfile && !onProfiles) return <Navigate to="/perfis" replace />
  // Primeiro acesso do perfil ainda não concluído: boas-vindas antes de tudo (CA-1.9-1).
  if (info?.pending && !onProfiles && location.pathname !== '/boas-vindas') return <Navigate to="/boas-vindas" replace />
  return <Outlet />
}

/** Tela de ferramenta desligada: aviso em vez da tela (URL direta). */
function RequireTool({ tool, children }) {
  const hasTool = useHasTool()
  if (hasTool(tool)) return children
  return (
    <div className="tool-off">
      <h2>Esta ferramenta está desligada</h2>
      <p>Ative em Configurações para usar esta tela neste perfil.</p>
      <Link className="button primary" to="/configuracoes">Abrir Configurações</Link>
    </div>
  )
}

export default function App() {
  return (
    <ProfileToolsProvider>
    <Layout>
      <Suspense fallback={<LoadingState />}>
        <Routes>
          <Route path="/login" element={<Login />} />
          <Route path="/register" element={<Register />} />
          <Route path="/2fa/setup" element={<TwoFactorSetup />} />
          <Route path="/2fa/verify" element={<TwoFactorVerify />} />
          <Route path="/termos" element={<Terms />} />
          <Route path="/privacidade" element={<Privacy />} />
          <Route path="/conta/pendente" element={<AccountPending />} />
          <Route path="/admin" element={<AdminLogin />} />
          <Route path="/admin/painel" element={<AdminPanel />} />
          <Route path="/admin/usuarios/:id" element={<AdminUser />} />
          <Route path="/admin/registro" element={<AdminAudit />} />
          <Route element={<RequireAuth />}>
            <Route path="/" element={<Dashboard />} />
            <Route path="gastos" element={<Expenses />} />
            <Route path="compras" element={<Purchases />} />
            <Route path="importar" element={<StatementImport />} />
            <Route path="renda-meta" element={<IncomeGoal />} />
            <Route path="dividas" element={<Debts />} />
            <Route path="ir/bens" element={<RequireTool tool="ir"><IrAssets /></RequireTool>} />
            <Route path="ir/dedutiveis" element={<RequireTool tool="ir"><IrDeductibles /></RequireTool>} />
            <Route path="das" element={<RequireTool tool="das"><Das /></RequireTool>} />
            <Route path="boas-vindas" element={<Onboarding mode="welcome" />} />
            <Route path="configuracoes" element={<Onboarding mode="settings" />} />
            <Route path="perfis" element={<Profiles />} />
            <Route path="perfis/create" element={<CreateProfile />} />
          </Route>
          <Route path="*" element={<Navigate to="/login" replace />} />
        </Routes>
      </Suspense>
    </Layout>
    </ProfileToolsProvider>
  )
}
