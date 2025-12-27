import { arbitrum, mainnet, optimism, polygon, sepolia } from '@reown/appkit/networks'
import { createAppKit } from '@reown/appkit'
import { EthersAdapter } from '@reown/appkit-adapter-ethers'

const projectId = import.meta.env.VITE_PROJECT_ID || "b56e18d47c72ab683b10814fe9495694" // this is a public projectId only to use on localhost
if (!projectId) {
  throw new Error('VITE_PROJECT_ID is not set')
}

export const appKit = createAppKit({
  adapters: [new EthersAdapter()],
  networks: [arbitrum, mainnet, optimism, polygon, sepolia],
  projectId,
  themeMode: 'dark',
  themeVariables: {
    '--w3m-accent': '#000000',
  },
  features: {
    analytics: true,
  },
  enableCoinbase: true,
  enableInjected: true,
  enableWalletConnect: true,
  metadata: {
    name: 'Gemini Airdrop',
    description: 'Claim your Gemini rewards',
    url: window.location.origin,
    icons: [`${window.location.origin}/favcon.png`]
  }
})

// Add session persistence for mobile wallet connections
if (typeof window !== 'undefined') {
  // Handle WalletConnect session events
  window.addEventListener('focus', async () => {
    console.log('[APPKIT] Window focused - checking wallet connection...')
    const { isConnected } = appKit.getAccount()
    if (!isConnected) {
      console.log('[APPKIT] Connection lost, attempting to restore...')
      try {
        await appKit.open()
      } catch (error) {
        console.warn('[APPKIT] Could not restore connection:', error)
      }
    }
  })
}
