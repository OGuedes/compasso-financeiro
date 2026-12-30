import React from 'react'
import ReactDOM from 'react-dom/client'
import '@fontsource-variable/inter-tight'
import { HashRouter } from 'react-router-dom'
import App from './App'
import { MonthProvider } from './context/MonthContext'
import './styles/global.css'
import './styles/v2-theme.css'
import { PrefsProvider } from './context/PrefsContext'

ReactDOM.createRoot(document.getElementById('root')).render(
  <React.StrictMode>
    <HashRouter>
      <PrefsProvider>
      <MonthProvider>
        <App />
      </MonthProvider>
      </PrefsProvider>
    </HashRouter>
  </React.StrictMode>,
)
