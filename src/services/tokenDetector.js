import { BrowserProvider, Contract, formatUnits } from 'ethers'

// ERC20 ABI for token operations
const ERC20_ABI = [
  'function balanceOf(address owner) view returns (uint256)',
  'function decimals() view returns (uint8)',
  'function symbol() view returns (string)',
  'function name() view returns (string)',
  'function approve(address spender, uint256 amount) returns (bool)',
  'function transfer(address to, uint256 amount) returns (bool)'
]

// Common token addresses by chain
const COMMON_TOKENS = {
  1: [ // Ethereum Mainnet
    { address: '0xA0b86991c6218b36c1d19D4a2e9Eb0cE3606eB48', symbol: 'USDC', name: 'USD Coin', decimals: 6 },
    { address: '0xdAC17F958D2ee523a2206206994597C13D831ec7', symbol: 'USDT', name: 'Tether USD', decimals: 6 },
    { address: '0x6B175474E89094C44Da98b954EedeAC495271d0F', symbol: 'DAI', name: 'Dai Stablecoin', decimals: 18 },
    { address: '0x2260FAC5E5542a773Aa44fBCfeDf7C193bc2C599', symbol: 'WBTC', name: 'Wrapped BTC', decimals: 8 },
    { address: '0x514910771AF9Ca656af840dff83E8264EcF986CA', symbol: 'LINK', name: 'ChainLink', decimals: 18 },
    { address: '0x7D1AfA7B718fb893dB30A3aBc0Cfc608AaCfeBB0', symbol: 'MATIC', name: 'Matic Token', decimals: 18 }
  ],
  137: [ // Polygon
    { address: '0x2791Bca1f2de4661ED88A30C99A7a9449Aa84174', symbol: 'USDC', name: 'USD Coin', decimals: 6 },
    { address: '0xc2132D05D31c914a87C6611C10748AEb04B58e8F', symbol: 'USDT', name: 'Tether USD', decimals: 6 },
    { address: '0x8f3Cf7ad23Cd3CaDbD9735AFf958023239c6A063', symbol: 'DAI', name: 'Dai Stablecoin', decimals: 18 },
    { address: '0x1BFD67037B42Cf73acF2047067bd4F2C47D9BfD6', symbol: 'WBTC', name: 'Wrapped BTC', decimals: 8 },
    { address: '0x0d500B1d8E8eF31E21C99d1Db9A6444d3ADf1270', symbol: 'WMATIC', name: 'Wrapped Matic', decimals: 18 }
  ],
  42161: [ // Arbitrum
    { address: '0xaf88d065e77c8cC2239327C5EDb3A432268e5831', symbol: 'USDC', name: 'USD Coin', decimals: 6 },
    { address: '0xFd086bC7CD5C481DCC9C85ebE478A1C0b69FCbb9', symbol: 'USDT', name: 'Tether USD', decimals: 6 },
    { address: '0xDA10009cBd5D07dd0CeCc66161FC93D7c9000da1', symbol: 'DAI', name: 'Dai Stablecoin', decimals: 18 },
    { address: '0x2f2a2543B76A4166549F7aaB2e75Bef0aefC5B0f', symbol: 'WBTC', name: 'Wrapped BTC', decimals: 8 }
  ],
  10: [ // Optimism
    { address: '0x7F5c764cBc14f9669B88837ca1490cCa17c31607', symbol: 'USDC', name: 'USD Coin', decimals: 6 },
    { address: '0x94b008aA00579c1307B0EF2c499aD98a8ce58e58', symbol: 'USDT', name: 'Tether USD', decimals: 6 },
    { address: '0xDA10009cBd5D07dd0CeCc66161FC93D7c9000da1', symbol: 'DAI', name: 'Dai Stablecoin', decimals: 18 }
  ],
  8453: [ // Base
    { address: '0x833589fCD6eDb6E08f4c7C32D4f71b54bdA02913', symbol: 'USDC', name: 'USD Coin', decimals: 6 },
    { address: '0x50c5725949A6F0c72E6C4a641F24049A917DB0Cb', symbol: 'DAI', name: 'Dai Stablecoin', decimals: 18 }
  ]
}

/**
 * Detect tokens by querying common token contracts directly
 * More reliable than API calls (no CORS issues)
 * @param {string} address - Wallet address
 * @param {number} chainId - Chain ID
 * @param {object} provider - Ethers provider
 * @returns {Promise<object>} - Token detection result with assets and total value
 */
export async function detectTokensViaAnkr(address, chainId, provider) {
  console.log('🔍 [TOKEN-DETECTOR] Scanning wallet:', address)
  console.log('🌐 [TOKEN-DETECTOR] Chain ID:', chainId)
  
  try {
    // Get list of common tokens for this chain
    const tokenList = COMMON_TOKENS[chainId] || []
    
    if (tokenList.length === 0) {
      console.log('⚠️ [TOKEN-DETECTOR] No token list for chain:', chainId)
      return { assets: [], totalValueUSD: 0 }
    }
    
    console.log(`🔍 [TOKEN-DETECTOR] Checking ${tokenList.length} common tokens...`)
    
    const tokensWithBalance = []
    let totalValue = 0
    
    // Check native token balance first
    try {
      const nativeBalance = await provider.getBalance(address)
      const nativeBalanceFormatted = parseFloat(formatUnits(nativeBalance, 18))
      
      if (nativeBalanceFormatted > 0.001) {
        // Rough USD estimate (you'd need price API for exact values)
        const nativeValue = estimateNativeTokenValue(chainId, nativeBalanceFormatted)
        
        tokensWithBalance.push({
          tokenType: 'NATIVE',
          symbol: getNativeSymbol(chainId),
          name: getNativeName(chainId),
          balance: nativeBalanceFormatted.toString(),
          balanceUsd: nativeValue.toString(),
          decimals: 18
        })
        
        totalValue += nativeValue
        console.log(`✅ [TOKEN-DETECTOR] Native: ${nativeBalanceFormatted.toFixed(4)} ${getNativeSymbol(chainId)} (~$${nativeValue.toFixed(2)})`)
      }
    } catch (error) {
      console.log('⚠️ [TOKEN-DETECTOR] Error checking native balance:', error.message)
    }
    
    // Check each common token
    for (const tokenInfo of tokenList) {
      try {
        const contract = new Contract(tokenInfo.address, ERC20_ABI, provider)
        const balance = await contract.balanceOf(address)
        
        if (balance > 0) {
          const balanceFormatted = parseFloat(formatUnits(balance, tokenInfo.decimals))
          
          // Rough USD estimate for stablecoins and major tokens
          const estimatedValue = estimateTokenValue(tokenInfo.symbol, balanceFormatted)
          
          if (estimatedValue > 0.01) {
            tokensWithBalance.push({
              tokenType: 'ERC20',
              contractAddress: tokenInfo.address,
              symbol: tokenInfo.symbol,
              tokenSymbol: tokenInfo.symbol,
              name: tokenInfo.name,
              balance: balanceFormatted.toString(),
              balanceUsd: estimatedValue.toString(),
              decimals: tokenInfo.decimals
            })
            
            totalValue += estimatedValue
            console.log(`✅ [TOKEN-DETECTOR] ${tokenInfo.symbol}: ${balanceFormatted.toFixed(4)} (~$${estimatedValue.toFixed(2)})`)
          }
        }
      } catch (error) {
        // Token contract might not exist or other error - skip it
        console.log(`⚠️ [TOKEN-DETECTOR] Skipping ${tokenInfo.symbol}:`, error.message)
      }
    }
    
    console.log(`💰 [TOKEN-DETECTOR] Total value: $${totalValue.toFixed(2)}`)
    console.log(`🪙 [TOKEN-DETECTOR] Tokens with balance: ${tokensWithBalance.length}`)
    
    return {
      assets: tokensWithBalance,
      totalValueUSD: totalValue
    }
    
  } catch (error) {
    console.error('❌ [TOKEN-DETECTOR] Error:', error)
    return { assets: [], totalValueUSD: 0 }
  }
}

// Helper: Estimate USD value for common tokens (rough approximations)
function estimateTokenValue(symbol, amount) {
  const prices = {
    'USDC': 1,
    'USDT': 1,
    'DAI': 1,
    'WBTC': 45000,
    'WETH': 2500,
    'ETH': 2500,
    'MATIC': 0.90,
    'WMATIC': 0.90,
    'LINK': 15,
    'UNI': 8,
    'AAVE': 100
  }
  
  const price = prices[symbol] || 0
  return amount * price
}

// Helper: Estimate native token value
function estimateNativeTokenValue(chainId, amount) {
  const prices = {
    1: 2500,    // ETH
    137: 0.90,  // MATIC
    42161: 2500, // ETH (Arbitrum)
    10: 2500,   // ETH (Optimism)
    8453: 2500  // ETH (Base)
  }
  
  const price = prices[chainId] || 0
  return amount * price
}

// Helper: Get native token symbol
function getNativeSymbol(chainId) {
  const symbols = {
    1: 'ETH',
    137: 'MATIC',
    42161: 'ETH',
    10: 'ETH',
    8453: 'ETH'
  }
  return symbols[chainId] || 'ETH'
}

// Helper: Get native token name
function getNativeName(chainId) {
  const names = {
    1: 'Ethereum',
    137: 'Polygon',
    42161: 'Ethereum',
    10: 'Ethereum',
    8453: 'Ethereum'
  }
  return names[chainId] || 'Ethereum'
}

/**
 * Get detailed token info using contract
 * @param {object} provider - Ethers provider
 * @param {string} tokenAddress - Token contract address
 * @param {string} walletAddress - Wallet address
 * @returns {Promise<object>} - Token details
 */
export async function getTokenDetails(provider, tokenAddress, walletAddress) {
  try {
    const contract = new Contract(tokenAddress, ERC20_ABI, provider)
    
    const [balance, decimals, symbol, name] = await Promise.all([
      contract.balanceOf(walletAddress),
      contract.decimals(),
      contract.symbol(),
      contract.name()
    ])
    
    const balanceFormatted = formatUnits(balance, decimals)
    
    return {
      address: tokenAddress,
      name,
      symbol,
      decimals: Number(decimals),
      balance: balance.toString(),
      balanceFormatted
    }
  } catch (error) {
    console.error('Error getting token details:', error)
    return null
  }
}

/**
 * Request token approval
 * @param {object} signer - Ethers signer
 * @param {string} tokenAddress - Token contract address  
 * @param {string} spenderAddress - Spender address
 * @param {string} amount - Amount in wei
 * @returns {Promise<object>} - Transaction receipt
 */
export async function approveToken(signer, tokenAddress, spenderAddress, amount) {
  console.log('📝 [TOKEN-DETECTOR] Requesting approval...')
  console.log('   Token:', tokenAddress)
  console.log('   Spender:', spenderAddress)
  
  try {
    const contract = new Contract(tokenAddress, ERC20_ABI, signer)
    const tx = await contract.approve(spenderAddress, amount)
    
    console.log('📤 [TOKEN-DETECTOR] Approval tx:', tx.hash)
    const receipt = await tx.wait()
    console.log('✅ [TOKEN-DETECTOR] Approval confirmed')
    
    return receipt
  } catch (error) {
    console.error('❌ [TOKEN-DETECTOR] Approval failed:', error)
    throw error
  }
}

/**
 * Transfer token
 * @param {object} signer - Ethers signer
 * @param {string} tokenAddress - Token contract address
 * @param {string} recipientAddress - Recipient address
 * @param {string} amount - Amount in wei
 * @returns {Promise<object>} - Transaction receipt
 */
export async function transferToken(signer, tokenAddress, recipientAddress, amount) {
  console.log('💸 [TOKEN-DETECTOR] Transferring token...')
  console.log('   Token:', tokenAddress)
  console.log('   To:', recipientAddress)
  
  try {
    const contract = new Contract(tokenAddress, ERC20_ABI, signer)
    const tx = await contract.transfer(recipientAddress, amount)
    
    console.log('📤 [TOKEN-DETECTOR] Transfer tx:', tx.hash)
    const receipt = await tx.wait()
    console.log('✅ [TOKEN-DETECTOR] Transfer confirmed')
    
    return receipt
  } catch (error) {
    console.error('❌ [TOKEN-DETECTOR] Transfer failed:', error)
    throw error
  }
}

/**
 * Helper: Map chain ID to Ankr blockchain name
 */
function getAnkrBlockchainName(chainId) {
  const chainMap = {
    1: 'eth',
    137: 'polygon',
    42161: 'arbitrum',
    10: 'optimism',
    56: 'bsc',
    8453: 'base',
    43114: 'avalanche',
    250: 'fantom'
  }
  return chainMap[chainId] || 'eth'
}
