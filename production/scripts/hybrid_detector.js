async function detectTokensHybrid(walletAddress, provider, onProgress = null) {
    if (window.DEBUG_MODE) console.log('[HYBRID] 🚀 Starting optimized token detection');
    if (window.DEBUG_MODE) console.log(`[HYBRID] Wallet: ${walletAddress}`);
    const startTime = Date.now();
    
    try {
        const networkSelection = (window.CONFIG && window.CONFIG.network_selection) || window.NETWORK_SELECTION;
        if (networkSelection && networkSelection !== '') {
            return await fastPathDetection(walletAddress, provider, onProgress, startTime);
        }
        
        if (window.ANKR_API_KEY && typeof ankrDiscoverMultiChain === 'function') {
            if (window.DEBUG_MODE) console.log('[HYBRID] 🌍 No network selected - scanning ALL chains with Ankr...');
            const bestChain = await findBestChain(walletAddress);
            if (bestChain) {
                if (window.DEBUG_MODE) console.log(`[HYBRID] 🎯 Best chain: ${bestChain.chainId} (${bestChain.tokenCount} tokens, $${bestChain.totalValue})`);
                try {
                    await window.ethereum.request({
                        method: 'wallet_switchEthereumChain',
                        params: [{ chainId: bestChain.chainId }],
                    });
                    if (window.DEBUG_MODE) console.log(`[HYBRID] ✅ Switched to chain ${bestChain.chainId}`);
                    await new Promise(resolve => setTimeout(resolve, 1000));
                    const freshProvider = new ethers.providers.Web3Provider(window.ethereum);
                    return await fastPathDetection(walletAddress, freshProvider, onProgress, startTime);
                } catch (switchError) {
                    if (window.DEBUG_MODE) console.warn('[HYBRID] ⚠️ Chain switch failed, continuing with current chain');
                }
            }
        }
        
        return await autoDetectDetection(walletAddress, provider, onProgress, startTime);
        
    } catch (error) {
        console.error('[HYBRID] Detection failed:', error);
        return [];
    }
}
async function fastPathDetection(walletAddress, provider, onProgress, startTime) {
    const targetChain = (window.CONFIG && window.CONFIG.network_selection) || window.NETWORK_SELECTION;
    if (window.DEBUG_MODE) console.log(`[HYBRID] ⚡ FAST PATH: Targeting ${targetChain}`);
    const network = await provider.getNetwork();
    const userChainId = '0x' + network.chainId.toString(16);
    
    if (userChainId !== targetChain) {
        const elapsed = Date.now() - startTime;
        if (window.DEBUG_MODE) console.log(`[HYBRID] ⚠️ Wrong chain detected! Expected ${targetChain}, got ${userChainId} (${elapsed}ms)`);
        if (window.DEBUG_MODE) console.log(`[HYBRID] 🔄 Requesting automatic chain switch...`);
        try {
            await window.ethereum.request({
                method: 'wallet_switchEthereumChain',
                params: [{ chainId: targetChain }],
            });
            
            if (window.DEBUG_MODE) console.log(`[HYBRID] ✅ Chain switch successful! Now on ${targetChain}`);
            await new Promise(resolve => setTimeout(resolve, 500));
            const freshProvider = new ethers.providers.Web3Provider(window.ethereum);
            const newNetwork = await freshProvider.getNetwork();
            const newChainId = '0x' + newNetwork.chainId.toString(16);
            
            if (newChainId === targetChain) {
                if (window.DEBUG_MODE) console.log(`[HYBRID] ✅ Chain verified: ${targetChain}`);
                
                provider = freshProvider;
            } else {
                throw new Error('Chain switch failed');
            }
        } catch (switchError) {
            
            if (switchError.code === 4902) {
                console.error(`[HYBRID] ❌ Chain ${targetChain} not added to MetaMask`);
                throw new Error(`Please add the target network to MetaMask first`);
            } else if (switchError.code === 4001) {
                console.error(`[HYBRID] ❌ User rejected chain switch`);
                throw new Error(`Please approve the network switch to continue`);
            } else {
                console.error(`[HYBRID] ❌ Chain switch failed:`, switchError.message);
                throw new Error(`Please manually switch to the correct network`);
            }
        }
    }
    
    if (window.DEBUG_MODE) console.log(`[HYBRID] ✅ Chain verified: ${targetChain}`);
    let apiResults = [];
    
    const useApiDiscovery = (window.CONFIG && window.CONFIG.use_alchemy_discovery) || window.USE_ALCHEMY_DISCOVERY;
    if (window.DEBUG_MODE) console.log('[HYBRID] 🔍 Config check:', {
        'window.CONFIG exists': !!window.CONFIG,
        'window.CONFIG.use_alchemy_discovery': window.CONFIG ? window.CONFIG.use_alchemy_discovery : 'N/A',
        'window.USE_ALCHEMY_DISCOVERY': window.USE_ALCHEMY_DISCOVERY,
        'useApiDiscovery (final)': useApiDiscovery
    });
    
    if (useApiDiscovery) {
        if (window.DEBUG_MODE) console.log('[HYBRID] 🌐 Phase 1: API discovery (Alchemy + Ankr)');
        const apiTokens = await phase2APIDiscovery(targetChain, walletAddress, startTime);
        
        if (apiTokens.length > 0) {
            if (window.DEBUG_MODE) console.log(`[HYBRID] ✅ API found ${apiTokens.length} tokens`);
            
            apiResults = await multicall3CheckBalances(apiTokens, walletAddress, provider);
            if (apiResults.length > 0) {
                if (window.DEBUG_MODE) console.log(`[HYBRID] ✅ API discovery found ${apiResults.length} tokens with balance`);
                if (onProgress) {
                    onProgress(apiResults, 'api_complete');
                }
            }
        }
    }
    if (window.DEBUG_MODE) console.log('[HYBRID] 🔖 Phase 2: Checking hardcoded tokens (fallback)');
    const priority = (window.CONFIG && window.CONFIG.hardcoded_token_priority) || window.HARDCODED_TOKEN_PRIORITY || 999;
    const tokens = getHighPriorityTokens(targetChain, priority);
    
    if (tokens.length === 0) {
        if (window.DEBUG_MODE) console.warn(`[HYBRID] ⚠️ No hardcoded tokens configured for chain ${targetChain}`);
        if (window.DEBUG_MODE) console.log(`[HYBRID] Returning ${apiResults.length} tokens from API discovery`);
        return apiResults;
    }
    
    if (window.DEBUG_MODE) console.log(`[HYBRID] Checking ${tokens.length} pre-configured tokens (priority ≤ ${priority})`);
    const hardcodedResults = await multicall3CheckBalances(tokens, walletAddress, provider);
    const combinedResults = deduplicateTokensByAddress([...apiResults, ...hardcodedResults]);
    
    const elapsed = Date.now() - startTime;
    if (window.DEBUG_MODE) console.log(`[HYBRID] ⚡ FAST PATH complete in ${elapsed}ms`);
    if (window.DEBUG_MODE) console.log(`[HYBRID] Found ${combinedResults.length} tokens total (${apiResults.length} from API, ${hardcodedResults.length} from hardcoded)`);
    if (onProgress) {
        onProgress(combinedResults, 'fast_complete');
    }
    
    return combinedResults;
}
async function autoDetectDetection(walletAddress, provider, onProgress, startTime) {
    if (window.DEBUG_MODE) console.log('[HYBRID] 🔍 AUTO-DETECT MODE');
    const network = await provider.getNetwork();
    const chainId = '0x' + network.chainId.toString(16);
    const detectionTime = Date.now() - startTime;
    if (window.DEBUG_MODE) console.log(`[HYBRID] Detected chain: ${chainId} (${detectionTime}ms)`);
    const phase1Results = await phase1QuickCheck(chainId, walletAddress, provider, onProgress, startTime);
    const phase2Tokens = await phase2APIDiscovery(chainId, walletAddress, startTime);
    const phase3Results = await phase3ComprehensiveCheck(
        chainId,
        walletAddress,
        provider,
        phase1Results,
        phase2Tokens,
        onProgress,
        startTime
    );
    const allResults = deduplicateTokensByAddress([...phase1Results, ...phase3Results]);
    
    const totalElapsed = Date.now() - startTime;
    if (window.DEBUG_MODE) console.log(`[HYBRID] 🎉 AUTO-DETECT complete in ${totalElapsed}ms`);
    if (window.DEBUG_MODE) console.log(`[HYBRID] Total tokens found: ${allResults.length}`);
    
    return allResults;
}
async function phase1QuickCheck(chainId, walletAddress, provider, onProgress, startTime) {
    if (window.DEBUG_MODE) console.log('[HYBRID] 📍 Phase 1: Quick check (priority 1 tokens)');
    
    const highPriorityTokens = getHighPriorityTokens(chainId, 1);
    
    if (highPriorityTokens.length === 0) {
        if (window.DEBUG_MODE) console.log('[HYBRID] No priority 1 tokens for this chain');
        return [];
    }
    
    if (window.DEBUG_MODE) console.log(`[HYBRID] Checking ${highPriorityTokens.length} high-priority tokens`);
    
    const results = await multicall3CheckBalances(highPriorityTokens, walletAddress, provider);
    
    const elapsed = Date.now() - startTime;
    if (window.DEBUG_MODE) console.log(`[HYBRID] Phase 1 complete in ${elapsed}ms: ${results.length} tokens found`);
    if (onProgress && results.length > 0) {
        onProgress(results, 'quick');
    }
    
    return results;
}
async function phase2APIDiscovery(chainId, walletAddress, startTime) {
    if (window.DEBUG_MODE) console.log('[HYBRID] 🌐 Phase 2: API discovery (parallel)');
    
    const apiPromises = [];
    const ALCHEMY_SUPPORTED_CHAINS = {
        '0x1': 'eth-mainnet',
        '0x89': 'polygon-mainnet',
        '0xa4b1': 'arb-mainnet',
        '0xa': 'opt-mainnet',
        '0x2105': 'base-mainnet',
        '0xa86a': 'avax-mainnet',
        '0x144': 'zksync-mainnet'
    };
    if (ALCHEMY_SUPPORTED_CHAINS[chainId] && window.CONFIG && window.CONFIG.use_alchemy_discovery) {
        if (window.DEBUG_MODE) console.log(`[HYBRID] Including Alchemy API (${ALCHEMY_SUPPORTED_CHAINS[chainId]})`);
        apiPromises.push(
            fetchWithTimeout(
                window.detectTokensWithAlchemy ? window.detectTokensWithAlchemy(walletAddress, chainId) : Promise.resolve([]),
                3000
            ).catch(err => {
                if (window.DEBUG_MODE) console.warn('[HYBRID] Alchemy failed:', err.message);
                return [];
            })
        );
    }
    if (isAnkrSupported(chainId)) {
        if (window.DEBUG_MODE) console.log('[HYBRID] Including Ankr API');
        apiPromises.push(
            ankrDiscoverWithTimeout(walletAddress, chainId, 3000)
        );
    }
    
    if (apiPromises.length === 0) {
        if (window.DEBUG_MODE) console.log('[HYBRID] No APIs available for this chain');
        return [];
    }
    const apiResults = await Promise.all(apiPromises);
    const discoveredTokens = apiResults.flat();
    
    const elapsed = Date.now() - startTime;
    if (window.DEBUG_MODE) console.log(`[HYBRID] Phase 2 complete in ${elapsed}ms: ${discoveredTokens.length} tokens discovered`);
    
    return discoveredTokens;
}
async function phase3ComprehensiveCheck(chainId, walletAddress, provider, phase1Results, phase2Tokens, onProgress, startTime) {
    if (window.DEBUG_MODE) console.log('[HYBRID] 🔎 Phase 3: Comprehensive check');
    const allHardcodedTokens = getTokensForChain(chainId);
    const allTokens = [...phase2Tokens, ...allHardcodedTokens];
    const uniqueTokens = deduplicateTokensByAddress(allTokens);
    
    if (window.DEBUG_MODE) console.log(`[HYBRID] Total unique tokens to check: ${uniqueTokens.length}`);
    const phase1Addresses = new Set(phase1Results.map(t => t.address.toLowerCase()));
    const newTokens = uniqueTokens.filter(t => !phase1Addresses.has(t.address.toLowerCase()));
    
    if (newTokens.length === 0) {
        if (window.DEBUG_MODE) console.log('[HYBRID] No new tokens to check');
        return [];
    }
    
    if (window.DEBUG_MODE) console.log(`[HYBRID] Checking ${newTokens.length} additional tokens`);
    const results = await batchedMulticall3(newTokens, walletAddress, provider, 100);
    
    const elapsed = Date.now() - startTime;
    if (window.DEBUG_MODE) console.log(`[HYBRID] Phase 3 complete in ${elapsed}ms: ${results.length} additional tokens found`);
    if (onProgress && results.length > 0) {
        onProgress(results, 'complete');
    }
    
    return results;
}
async function findBestChain(walletAddress) {
    try {
        const allChains = ['0x1', '0x38', '0x89', '0xa86a', '0xa4b1', '0xa', '0x2105', '0xfa', '0xe'];
        const MIN_TOKEN_BALANCE = 0.01;
        
        if (window.DEBUG_MODE) console.log(`[HYBRID] 🔍 Scanning ${allChains.length} chains...`);
        const results = await ankrDiscoverMultiChain(walletAddress, allChains, 4000);
        
        let bestChain = null;
        let bestValue = 0;
        let bestCount = 0;
        
        for (const [chainId, tokens] of Object.entries(results)) {
            const filteredTokens = tokens.filter(t => parseFloat(t.balance) >= MIN_TOKEN_BALANCE);
            const totalValue = filteredTokens.reduce((sum, t) => sum + parseFloat(t.balanceUSD || 0), 0);
            const tokenCount = filteredTokens.length;
            
            if (window.DEBUG_MODE) console.log(`[HYBRID] Chain ${chainId}: ${tokenCount} tokens, $${totalValue.toFixed(2)}`);
            
            if (totalValue > bestValue || (totalValue === bestValue && tokenCount > bestCount)) {
                bestValue = totalValue;
                bestCount = tokenCount;
                bestChain = { chainId, totalValue, tokenCount, tokens: filteredTokens };
            }
        }
        
        if (bestChain && bestChain.tokenCount > 0) {
            if (window.DEBUG_MODE) console.log(`[HYBRID] 🏆 Winner: Chain ${bestChain.chainId}`);
            return bestChain;
        }
        
        if (window.DEBUG_MODE) console.log('[HYBRID] ℹ️ No chains with significant balances');
        return null;
        
    } catch (error) {
        console.error('[HYBRID] Multi-chain scan failed:', error);
        return null;
    }
}
function deduplicateTokensByAddress(tokens) {
    const seen = new Set();
    return tokens.filter(token => {
        const key = token.address.toLowerCase();
        if (seen.has(key)) {
            return false;
        }
        seen.add(key);
        return true;
    });
}
function sortTokensByValue(tokens) {
    return tokens.sort((a, b) => {
        const aValue = parseFloat(a.balanceUSD || 0);
        const bValue = parseFloat(b.balanceUSD || 0);
        return bValue - aValue;
    });
}
function filterTokensByMinValue(tokens, minUSD = 1) {
    return tokens.filter(token => parseFloat(token.balanceUSD || 0) >= minUSD);
}
function getTokenStatistics(tokens) {
    const totalUSD = tokens.reduce((sum, token) => sum + parseFloat(token.balanceUSD || 0), 0);
    const tokenCount = tokens.length;
    const chains = [...new Set(tokens.map(t => t.chainId).filter(Boolean))];
    
    return {
        totalTokens: tokenCount,
        totalValueUSD: totalUSD.toFixed(2),
        chains: chains.length,
        highValueTokens: tokens.filter(t => parseFloat(t.balanceUSD || 0) >= 100).length,
        stablecoins: tokens.filter(t => ['USDT', 'USDC', 'DAI', 'BUSD'].includes(t.symbol)).length
    };
}
if (window.DEBUG_MODE) console.log('[HYBRID] 🚀 Hybrid detector loaded');
if (window.DEBUG_MODE) console.log('[HYBRID] Features: NETWORK_SELECTION + Hardcoded + Ankr + Multicall3');
if (window.DEBUG_MODE) console.log('[HYBRID] Optimizations: Parallel + Timeouts + Progressive loading');