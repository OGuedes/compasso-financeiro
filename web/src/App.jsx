import { lazy, Suspense, useEffect, useState } from 'react'
import { Navigate, Outlet, Route, Routes } from 'react-router-dom'
import Layout from './components/Layout'
import { LoadingState } from './components/Feedback'

const Dashboard = lazy(() => import('./pages/Dashboard'))
const Expenses = lazy(() => import('./pages/Expenses'))
const Purchases = lazy(() => import('./pages/Purchases'))
const IncomeGoal = lazy(() => import('./pages/IncomeGoal'))
const Debts = lazy(() => import('./pages/Debts'))
const IrAssets = lazy(() => import('./pages/IrAssets'))
const IrDeductibles = lazy(() => import('./pages/IrDeductibles'))
const Das = lazy(() => import('./pages/Das'))
const Login = lazy(() => import('./pages/Login'))
const Register = lazy(() => import('./pages/Register'))
const TwoFactorSetup = lazy(() => import('./pages/TwoFactorSetup'))
const TwoFactorVerify = lazy(() => import('./pages/TwoFactorVerify'))
const Profiles = lazy(() => import('./pages/Profiles'))
const CreateProfile = lazy(() => import('./pages/CreateProfile'))

function RequireAuth() {
  const [checked, setChecked] = useState(false)
  const token = localStorage.getItem('compasso_token')

  useEffect(() => {
    setChecked(true)
  }, [])

  if (!checked) return <LoadingState label="Verificando a sua sessão…" />
  if (!token) return <Navigate to="/login" replace />
  return <Outlet />
}

export default function App() {
  return (
    <Layout>
      <Suspense fallback={<LoadingState />}>
        <Routes>
          <Route path="/login" element={<Login />} />
          <Route path="/register" element={<Register />} />
          <Route path="/2fa/setup" element={<TwoFactorSetup />} />
          <Route path="/2fa/verify" element={<TwoFactorVerify />} />
          <Route element={<RequireAuth />}>
            <Route path="/" element={<Dashboard />} />
            <Route path="gastos" element={<Expenses />} />
            <Route path="compras" element={<Purchases />} />
            <Route path="renda-meta" element={<IncomeGoal />} />
            <Route path="dividas" element={<Debts />} />
            <Route path="ir/bens" element={<IrAssets />} />
            <Route path="ir/dedutiveis" element={<IrDeductibles />} />
            <Route path="das" element={<Das />} />
            <Route path="perfis" element={<Profiles />} />
            <Route path="perfis/create" element={<CreateProfile />} />
          </Route>
          <Route path="*" element={<Navigate to="/login" replace />} />
        </Routes>
      </Suspense>
    </Layout>
  )
}
