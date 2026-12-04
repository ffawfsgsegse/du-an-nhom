import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import { BrowserRouter, HashRouter } from 'react-router-dom'
import App from './App'
import { phpHost } from './lib/phpHost'
import '@fontsource-variable/inter'
import './styles.css'

const Router = phpHost ? HashRouter : BrowserRouter

createRoot(document.getElementById('root')!).render(
  <StrictMode><Router><App /></Router></StrictMode>,
)
